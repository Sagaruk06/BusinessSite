<?php

namespace App\Services;

use App\Models\Business;
use App\Models\BusinessFact;
use App\Models\BusinessSource;
use Illuminate\Support\Facades\Http;

class ResearchService
{
    public function collect(Business $business): void
    {
        $urls = array_filter([$business->website_url, $business->google_business_url, ...array_values($business->social_links ?? [])]);
        foreach (array_unique($urls) as $url) {
            $this->extractUrl($business, $url, 'submitted_link');
        }
        if (config('services.search.key') && config('services.search.engine_id')) {
            $response = Http::timeout(10)->retry(2, 500)->get('https://www.googleapis.com/customsearch/v1', ['key' => config('services.search.key'), 'cx' => config('services.search.engine_id'), 'q' => "{$business->name} {$business->city}"]);
            foreach ($response->json('items', []) as $item) {
                $this->extractUrl($business, $item['link'], 'search_result');
            }
        }
    }

    public function extractUrl(Business $business, string $url, string $type): BusinessSource
    {
        if (! $this->isSafeHttpUrl($url)) {
            return $business->sources()->firstOrCreate(['url' => $url], ['type' => $type, 'status' => 'unavailable', 'metadata' => ['reason' => 'The URL is not safe for server-side research.']]);
        }
        $source = $business->sources()->firstOrCreate(['url' => $url], ['type' => $type, 'status' => 'pending']);
        try {
            $response = Http::timeout(10)->retry(2, 500)->withHeaders(['User-Agent' => 'BusinessSite/1.0'])->get($url);
            if (! $response->successful() || ! str_contains((string) $response->header('Content-Type'), 'text/html')) {
                throw new \RuntimeException('Source is unavailable or not HTML.');
            }
            $text = trim(preg_replace('/\s+/', ' ', strip_tags($response->body())));
            $source->update(['status' => 'extracted', 'extracted_text' => mb_substr($text, 0, 50000), 'extracted_at' => now()]);
            $this->captureCandidates($business, $source, $text);
        } catch (\Throwable $e) {
            $source->update(['status' => 'unavailable', 'metadata' => ['reason' => mb_substr($e->getMessage(), 0, 300)]]);
        }

        return $source->fresh();
    }

    private function isSafeHttpUrl(string $url): bool
    {
        $parts = parse_url($url);
        if (! in_array($parts['scheme'] ?? null, ['http', 'https'], true) || empty($parts['host'])) {
            return false;
        }
        $ip = gethostbyname($parts['host']);

        return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
    }

    private function captureCandidates(Business $business, BusinessSource $source, string $text): void
    {
        foreach (array_unique(preg_match_all('/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i', $text, $m) ? $m[0] : []) as $email) {
            BusinessFact::firstOrCreate(['business_id' => $business->id, 'business_source_id' => $source->id, 'field' => 'email', 'value' => $email], ['status' => 'candidate']);
        }
        foreach (array_unique(preg_match_all('/(?:\+?\d[\d\s().-]{7,}\d)/', $text, $m) ? $m[0] : []) as $phone) {
            BusinessFact::firstOrCreate(['business_id' => $business->id, 'business_source_id' => $source->id, 'field' => 'phone', 'value' => trim($phone)], ['status' => 'candidate']);
        }
    }
}
