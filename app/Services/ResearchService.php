<?php

namespace App\Services;

use App\Models\Business;
use App\Models\BusinessFact;
use App\Models\BusinessSource;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Psr\Http\Message\ResponseInterface;
use RuntimeException;

class ResearchService
{
    private const MAX_REDIRECTS = 3;

    private const MAX_HTML_BYTES = 2_000_000;

    public function collect(Business $business): void
    {
        $urls = array_filter([$business->website_url, $business->google_business_url, ...array_values($business->social_links ?? [])]);
        foreach (array_unique($urls) as $url) {
            $this->extractUrl($business, $url, 'submitted_link');
        }
        if (config('services.search.key') && config('services.search.engine_id')) {
            $response = Http::timeout(10)->retry(2, 500)->get('https://www.googleapis.com/customsearch/v1', ['key' => config('services.search.key'), 'cx' => config('services.search.engine_id'), 'q' => "{$business->name} {$business->city}"]);
            foreach ($response->json('items', []) as $item) {
                if (isset($item['link']) && is_string($item['link'])) {
                    $this->extractUrl($business, $item['link'], 'search_result');
                }
            }
        }
    }

    public function extractUrl(Business $business, string $url, string $type): BusinessSource
    {
        $source = $business->sources()->firstOrCreate(['url' => $url], ['type' => $type, 'status' => 'pending']);
        if ($this->resolvePublicAddress($url) === null) {
            $this->markUnavailable($source, 'The URL resolves to a private, reserved, or invalid address.');

            return $source->fresh();
        }

        try {
            $page = $this->fetchHtml($url);
            $parsed = $this->parseHtml($page['body']);
            $fields = $this->captureCandidates($business, $source, $parsed['text']);
            $fields = array_merge($fields, $this->captureHtmlMetadataCandidates($business, $source, $parsed['metadata_candidates']));
            $fields = array_merge($fields, $this->captureStructuredDataCandidates($business, $source, $parsed['structured_data']));
            $fields = array_merge($fields, $this->captureProductCardCandidates($business, $source, $parsed['document']));
            $fields = array_values(array_unique($fields));

            $text = mb_substr($parsed['text'], 0, 50000);
            $hasUsableContent = trim($text) !== '' || $fields !== [];
            $metadata = array_merge($source->metadata ?? [], [
                'extraction_method' => 'html-dom-metadata-jsonld',
                'content_type' => $page['content_type'],
                'final_url' => $page['final_url'],
                'redirect_count' => $page['redirect_count'],
                'page_title' => $parsed['title'],
                'javascript_rendered' => $parsed['javascript_rendered'],
                'candidate_fields' => $fields,
                'candidate_count' => $business->facts()
                    ->where('business_source_id', $source->id)
                    ->where('status', 'candidate')
                    ->count(),
            ]);

            if ($hasUsableContent) {
                unset($metadata['reason']);
            } else {
                $metadata['reason'] = $parsed['javascript_rendered']
                    ? 'The page returned an application shell with no supported static content; JavaScript rendering is not available.'
                    : 'The page returned no usable visible text or supported metadata.';
            }

            $source->update([
                'status' => $hasUsableContent ? 'extracted' : 'unavailable',
                'extracted_text' => $text,
                'extracted_at' => now(),
                'metadata' => $metadata,
            ]);
        } catch (ConnectionException $exception) {
            $this->markUnavailable($source, 'The source could not be reached: '.$exception->getMessage());
        } catch (RuntimeException $exception) {
            $this->markUnavailable($source, $exception->getMessage());
        }

        return $source->fresh();
    }

    public function captureCandidates(Business $business, BusinessSource $source, string $text): array
    {
        $candidates = ['email' => [], 'phone' => []];

        preg_match_all('/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i', $text, $emails);
        $candidates['email'] = array_values(array_unique($emails[0] ?? []));

        preg_match_all('/(?:\+?\d[\d\s().-]{7,}\d)/', $text, $phones);
        foreach (array_unique($phones[0] ?? []) as $phone) {
            $phone = trim($phone, " \t\n\r\0\x0B.,;");
            $digits = preg_replace('/\D/', '', $phone);
            if (strlen($digits) >= 8 && strlen($digits) <= 15) {
                $candidates['phone'][] = $phone;
            }
        }

        return $this->storeCandidates($business, $source, $candidates)['fields'];
    }

    private function fetchHtml(string $url): array
    {
        $currentUrl = $url;
        $redirectCount = 0;

        while (true) {
            $resolution = $this->resolvePublicAddress($currentUrl);
            if ($resolution === null) {
                throw new RuntimeException('The source or a redirect targets a private, reserved, or invalid address.');
            }

            $curlOptions = [];
            if ($resolution['curl_resolve'] !== null) {
                $curlOptions[CURLOPT_RESOLVE] = [$resolution['curl_resolve']];
            }

            $options = [
                'allow_redirects' => false,
                'connect_timeout' => 5,
                'on_headers' => static function (ResponseInterface $response): void {
                    $contentLength = $response->getHeaderLine('Content-Length');
                    if (ctype_digit($contentLength) && (int) $contentLength > self::MAX_HTML_BYTES) {
                        throw new RuntimeException('The HTML response exceeds the 2 MB extraction limit.');
                    }
                },
            ];
            if ($curlOptions !== []) {
                $options['curl'] = $curlOptions;
            }

            $response = Http::timeout(15)
                ->retry(1, 500)
                ->withOptions($options)
                ->withHeaders(['User-Agent' => 'BusinessSite/1.0'])
                ->get($currentUrl);

            if (in_array($response->status(), [301, 302, 303, 307, 308], true)) {
                $location = $response->header('Location');
                if (! is_string($location) || trim($location) === '') {
                    throw new RuntimeException('The source returned a redirect without a destination.');
                }
                if ($redirectCount >= self::MAX_REDIRECTS) {
                    throw new RuntimeException('The source exceeded the redirect limit.');
                }

                $currentUrl = $this->resolveRedirectUrl($currentUrl, $location);
                $redirectCount++;

                continue;
            }

            if (! $response->successful()) {
                $status = $response->status();
                $detail = match ($status) {
                    401, 403 => ' (access denied)',
                    404 => ' (not found)',
                    429 => ' (rate limited)',
                    default => '',
                };
                throw new RuntimeException("The source returned HTTP {$status}{$detail}.");
            }

            $contentType = strtolower(trim(explode(';', (string) $response->header('Content-Type'), 2)[0]));
            if (! in_array($contentType, ['text/html', 'application/xhtml+xml'], true)) {
                throw new RuntimeException('The source response is not HTML ('.$contentType.').');
            }

            $body = $response->body();
            if (strlen($body) > self::MAX_HTML_BYTES) {
                throw new RuntimeException('The HTML response exceeds the 2 MB extraction limit.');
            }

            return [
                'body' => $body,
                'content_type' => $contentType,
                'final_url' => $currentUrl,
                'redirect_count' => $redirectCount,
            ];
        }
    }

    private function resolveRedirectUrl(string $baseUrl, string $location): string
    {
        $location = trim($location);
        if (preg_match('/^[a-z][a-z0-9+.-]*:/i', $location)) {
            return $location;
        }

        $parts = parse_url($baseUrl);
        if (! is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
            throw new RuntimeException('The source returned an invalid redirect destination.');
        }

        $host = $parts['host'];
        if (str_contains($host, ':') && ! str_starts_with($host, '[')) {
            $host = '['.$host.']';
        }
        $origin = $parts['scheme'].'://'.$host.(isset($parts['port']) ? ':'.$parts['port'] : '');

        if (str_starts_with($location, '//')) {
            return $parts['scheme'].':'.$location;
        }
        if (str_starts_with($location, '/')) {
            return $origin.$location;
        }

        $path = $parts['path'] ?? '/';
        if (str_starts_with($location, '?') || str_starts_with($location, '#')) {
            return $origin.$path.$location;
        }

        $directory = substr($path, 0, strrpos($path, '/') + 1);

        return $origin.$directory.$location;
    }

    private function parseHtml(string $html): array
    {
        $document = new DOMDocument;
        $previousLibxmlSetting = libxml_use_internal_errors(true);
        try {
            $loaded = $document->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousLibxmlSetting);
        }

        if (! $loaded) {
            throw new RuntimeException('The HTML response could not be parsed.');
        }

        $xpath = new DOMXPath($document);
        $meta = [];
        foreach ($xpath->query('//meta[@name or @property]') as $tag) {
            $key = strtolower($tag->getAttribute('name') ?: $tag->getAttribute('property'));
            if ($key !== '') {
                $meta[$key] = $tag->getAttribute('content');
            }
        }

        $title = trim($document->getElementsByTagName('title')->item(0)?->textContent ?? '');
        $metadataCandidates = [
            'business_name' => array_values(array_filter([$meta['og:site_name'] ?? null, $meta['application-name'] ?? null])),
            'description' => array_values(array_filter([$meta['description'] ?? null, $meta['og:description'] ?? null, $meta['twitter:description'] ?? null])),
        ];
        $structuredData = [];
        foreach ($xpath->query('//script[@type]') as $script) {
            if (strtolower(trim(explode(';', $script->getAttribute('type'), 2)[0])) !== 'application/ld+json') {
                continue;
            }

            $data = json_decode($script->textContent, true, 64);
            if (is_array($data)) {
                $this->collectStructuredNodes($data, $structuredData);
            }
        }

        $scriptCount = $xpath->query('//script')->length;
        foreach ($xpath->query('//script|//style|//noscript|//template|//svg') as $node) {
            $node->parentNode?->removeChild($node);
        }

        $body = $document->getElementsByTagName('body')->item(0);
        $text = preg_replace('/\s+/u', ' ', trim($body?->textContent ?? '')) ?? '';

        return [
            'document' => $document,
            'text' => $text,
            'title' => mb_substr($title, 0, 300),
            'metadata_candidates' => $metadataCandidates,
            'structured_data' => $structuredData,
            'javascript_rendered' => mb_strlen($text) < 160 && $scriptCount > 0,
        ];
    }

    private function collectStructuredNodes(array $value, array &$nodes, bool $insideItemList = false, int $depth = 0): void
    {
        if ($depth > 12 || count($nodes) >= 500) {
            return;
        }

        $types = $this->schemaTypes($value);
        if ($types !== []) {
            $nodes[] = ['value' => $value, 'inside_item_list' => $insideItemList];
        }
        $childInsideItemList = $insideItemList || array_intersect(['itemlist', 'listitem'], $types) !== [];

        foreach ($value as $child) {
            if (is_array($child)) {
                $this->collectStructuredNodes($child, $nodes, $childInsideItemList, $depth + 1);
            }
        }
    }

    private function schemaTypes(array $node): array
    {
        $types = [];
        foreach ((array) ($node['@type'] ?? []) as $type) {
            if (! is_string($type)) {
                continue;
            }

            $parts = preg_split('/[\/#]/', rtrim($type, '/#'));
            $label = strtolower((string) end($parts));
            if ($label !== '') {
                $types[] = $label;
            }
        }

        return array_values(array_unique($types));
    }

    private function captureHtmlMetadataCandidates(Business $business, BusinessSource $source, array $candidates): array
    {
        return $this->storeCandidates($business, $source, $candidates)['fields'];
    }

    private function captureStructuredDataCandidates(Business $business, BusinessSource $source, array $nodes): array
    {
        $candidates = [];
        $businessTypes = [
            'organization', 'localbusiness', 'store', 'restaurant', 'bakery', 'cafeorcoffeeshop',
            'foodestablishment', 'medicalbusiness', 'medicalclinic', 'professionalservice', 'itservice',
        ];

        foreach ($nodes as $entry) {
            $node = $entry['value'];
            $types = $this->schemaTypes($node);
            $isBusiness = ! $entry['inside_item_list'] && array_intersect($businessTypes, $types) !== [];

            if ($isBusiness) {
                $this->addCandidate($candidates, 'business_name', $node['name'] ?? null);
                $this->addCandidate($candidates, 'description', $node['description'] ?? null);
                $this->addCandidate($candidates, 'email', $node['email'] ?? null);
                $this->addCandidate($candidates, 'phone', $node['telephone'] ?? null);
                $this->addCandidate($candidates, 'address', $this->formatAddress($node['address'] ?? null));
                $this->addCandidate($candidates, 'opening_hours', $node['openingHours'] ?? null);

                foreach ($this->asList($node['contactPoint'] ?? []) as $contact) {
                    if (is_array($contact)) {
                        $this->addCandidate($candidates, 'email', $contact['email'] ?? null);
                        $this->addCandidate($candidates, 'phone', $contact['telephone'] ?? null);
                    }
                }
            }

            if (in_array('product', $types, true)) {
                $name = $node['name'] ?? null;
                $this->addCandidate($candidates, 'product_name', $name);
                $this->addCandidate($candidates, 'product_description', $node['description'] ?? null);
                foreach ($this->asList($node['offers'] ?? []) as $offer) {
                    if (is_array($offer)) {
                        $priceSpecification = is_array($offer['priceSpecification'] ?? null) ? $offer['priceSpecification'] : [];
                        $price = $offer['price'] ?? $priceSpecification['price'] ?? null;
                        $currency = $offer['priceCurrency'] ?? $priceSpecification['priceCurrency'] ?? null;
                        $this->addCandidate($candidates, 'product_price', $this->formatProductPrice($name, $price, $currency));
                    }
                }
            }

            if (in_array('service', $types, true)) {
                $this->addCandidate($candidates, 'service_name', $node['name'] ?? null);
                $this->addCandidate($candidates, 'service_description', $node['description'] ?? null);
            }
        }

        return $this->storeCandidates($business, $source, $candidates)['fields'];
    }

    private function captureProductCardCandidates(Business $business, BusinessSource $source, DOMDocument $document): array
    {
        $xpath = new DOMXPath($document);
        $candidates = [];
        $cards = 0;

        foreach ($xpath->query('//*[@class or @id or @itemtype]') as $card) {
            if (! $card instanceof DOMElement || ++$cards > 2000) {
                break;
            }

            $marker = strtolower($card->getAttribute('class').' '.$card->getAttribute('id').' '.$card->getAttribute('itemtype'));
            if (! preg_match('/product|item|catalog/i', $marker)) {
                continue;
            }

            $names = [];
            $prices = [];
            foreach ($xpath->query('.//*', $card) as $child) {
                if (! $child instanceof DOMElement) {
                    continue;
                }

                $childMarker = strtolower($child->getAttribute('class').' '.$child->getAttribute('id'));
                $itemprop = strtolower($child->getAttribute('itemprop'));
                $tagName = strtolower($child->tagName);
                if ($itemprop === 'name' || preg_match('/title|product.?name|item.?name/i', $childMarker) || in_array($tagName, ['h1', 'h2', 'h3', 'h4', 'h5', 'h6'], true)) {
                    $name = $this->cleanCandidateValue($child->textContent);
                    if ($name !== null) {
                        $names[] = $name;
                    }
                }

                if ($itemprop === 'price' || str_contains($childMarker, 'price')) {
                    $priceText = $child->getAttribute('content') ?: $child->textContent;
                    if (preg_match_all('/(?:₹|INR|Rs\.?|[$£€])\s?[\d,]+(?:\.\d{1,2})?/iu', $priceText, $matches)) {
                        foreach ($matches[0] as $match) {
                            $prices[] = trim(preg_replace('/\s+/', ' ', $match));
                        }
                    }
                }
            }

            $names = array_values(array_unique($names));
            $prices = array_values(array_unique($prices));
            if (count($names) === 1 && count($prices) === 1) {
                $this->addCandidate($candidates, 'product_name', $names[0]);
                $this->addCandidate($candidates, 'product_price', $names[0].' — '.$prices[0]);
            }
        }

        return $this->storeCandidates($business, $source, $candidates)['fields'];
    }

    private function formatAddress(mixed $address): ?string
    {
        if (is_string($address)) {
            return $address;
        }
        if (! is_array($address)) {
            return null;
        }

        $parts = [];
        foreach (['streetAddress', 'addressLocality', 'addressRegion', 'postalCode', 'addressCountry'] as $key) {
            $value = $address[$key] ?? null;
            if (is_array($value)) {
                $value = $value['name'] ?? null;
            }
            if (is_string($value) && trim($value) !== '') {
                $parts[] = trim($value);
            }
        }

        return $parts === [] ? null : implode(', ', array_unique($parts));
    }

    private function formatProductPrice(mixed $name, mixed $price, mixed $currency): ?string
    {
        if (! is_string($name) || ! is_numeric($price)) {
            return null;
        }

        $currencySymbol = match (strtoupper((string) $currency)) {
            'INR' => '₹',
            'USD' => '$',
            'GBP' => '£',
            'EUR' => '€',
            default => strtoupper((string) $currency),
        };
        $displayPrice = $currencySymbol === '' ? (string) $price : $currencySymbol.' '.$price;

        return $name.' — '.$displayPrice;
    }

    private function asList(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        return array_is_list($value) ? $value : [$value];
    }

    private function addCandidate(array &$candidates, string $field, mixed $value): void
    {
        if (is_string($value)) {
            $candidates[$field][] = $value;
        }
    }

    private function storeCandidates(Business $business, BusinessSource $source, array $candidates): array
    {
        if ($source->business_id !== $business->id) {
            throw new \InvalidArgumentException('Evidence sources must belong to the same business as their facts.');
        }

        $fields = [];
        $count = 0;
        foreach ($candidates as $field => $values) {
            if (! is_string($field) || ! is_array($values)) {
                continue;
            }

            foreach (array_slice(array_unique($values), 0, 20) as $value) {
                if (! is_string($value) || ($value = $this->cleanCandidateValue($value)) === null || $count >= 100) {
                    continue;
                }

                BusinessFact::firstOrCreate(
                    [
                        'business_id' => $business->id,
                        'business_source_id' => $source->id,
                        'field' => $field,
                        'value' => $value,
                    ],
                    ['status' => 'candidate'],
                );
                $fields[] = $field;
                $count++;
            }
        }

        return ['fields' => array_values(array_unique($fields)), 'count' => $count];
    }

    private function cleanCandidateValue(string $value): ?string
    {
        $value = preg_replace('/\s+/u', ' ', trim(strip_tags($value))) ?? '';
        if ($value === '' || mb_strlen($value) > 500 || ! preg_match('/[\pL\pN]/u', $value)) {
            return null;
        }

        return $value;
    }

    private function resolvePublicAddress(string $url): ?array
    {
        $parts = parse_url($url);
        if (! is_array($parts)
            || ! in_array($parts['scheme'] ?? null, ['http', 'https'], true)
            || empty($parts['host'])
            || isset($parts['user'])
            || isset($parts['pass'])) {
            return null;
        }

        $host = trim($parts['host'], '[]');
        $port = $parts['port'] ?? ($parts['scheme'] === 'https' ? 443 : 80);
        if ($port < 1 || $port > 65535) {
            return null;
        }

        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return $this->isPublicIp($host) ? ['curl_resolve' => null] : null;
        }

        if (! extension_loaded('curl') || ! defined('CURLOPT_RESOLVE')) {
            return null;
        }

        $records = dns_get_record($host, DNS_A | DNS_AAAA);
        if (! is_array($records)) {
            return null;
        }

        $addresses = [];
        foreach ($records as $record) {
            $address = $record['ip'] ?? $record['ipv6'] ?? null;
            if ($address === null) {
                continue;
            }
            if (! $this->isPublicIp($address)) {
                return null;
            }
            $addresses[] = $address;
        }

        if ($addresses === []) {
            return null;
        }

        $address = $addresses[0];
        if (filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
            $address = '['.$address.']';
        }

        return ['curl_resolve' => "{$host}:{$port}:{$address}"];
    }

    private function markUnavailable(BusinessSource $source, string $reason): void
    {
        $metadata = array_merge($source->metadata ?? [], ['reason' => mb_substr($reason, 0, 300)]);
        $source->update(['status' => 'unavailable', 'metadata' => $metadata]);
    }

    private function isPublicIp(string $ip): bool
    {
        return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
    }
}
