<?php

namespace App\Services;

use App\Models\Business;
use Illuminate\Support\Facades\Http;

class GeminiWebsiteService
{
    public function generate(Business $business): array
    {
        $key = config('services.gemini.key');
        if (! $key) {
            throw new \RuntimeException('Gemini is not configured. Add GEMINI_API_KEY to .env.');
        }

        $facts = $business->facts()
            ->where('status', 'verified')
            ->get(['field', 'value']);
        if ($facts->isEmpty()) {
            throw new \RuntimeException('Verify at least one business fact before generating website content.');
        }
        if (! $facts->contains(fn ($fact): bool => $fact->field === 'business_name' && filled($fact->value))) {
            throw new \RuntimeException('Verify the business name before generating website content.');
        }
        if (app(BusinessFactReviewService::class)->conflicts($business->facts()->get())->isNotEmpty()) {
            throw new \RuntimeException('Resolve conflicting facts before generating website content.');
        }

        $themes = app(WebsiteThemeService::class);
        $category = $themes->category($business);
        $hasImages = $business->files()->where('kind', 'photo')->exists();
        $fields = $facts->pluck('field')->unique()->values()->all();
        $sectionKeys = $themes->sectionKeys($category, $fields, $hasImages);
        $layouts = config('website-themes.layouts');
        $ctaLabels = config('website-themes.cta_labels');
        $sectionSchema = [
            'type' => 'object',
            'required' => ['key', 'title', 'body', 'cta', 'layout', 'fact_refs'],
            'properties' => [
                'key' => ['type' => 'string', 'enum' => $sectionKeys],
                'title' => ['type' => 'string'],
                'body' => ['type' => 'string'],
                'cta' => ['type' => 'string', 'enum' => [...$ctaLabels, '']],
                'layout' => ['type' => 'string', 'enum' => $layouts],
                'fact_refs' => ['type' => 'array', 'items' => ['type' => 'string', 'enum' => $fields]],
            ],
        ];
        $categoryLabel = config("website-themes.categories.{$category}.label");
        $verifiedName = $facts->firstWhere('field', 'business_name')->value;
        $prompt = implode("\n", [
            'Return JSON only with this structure: {"sections":[{"key":"hero","title":"","body":"","cta":"","layout":"split","fact_refs":["business_name"]}]}.',
            'Create only sections from this allowlist: '.implode(', ', $sectionKeys).'. Omit a section if the verified facts do not support it.',
            'The selected category is a visual design hint only: '.$categoryLabel.'. It is not evidence that the business offers any particular service or product.',
            'Use only the verified fact objects below for factual copy. Do not infer or invent services, products, menus, contact details, addresses, prices, testimonials, awards, quality claims, hours, or locations.',
            'Each section must list the verified fact field names that directly support its copy in fact_refs. Do not cite fields that do not support the sentence.',
            'Keep copy concise and distinct between sections. Do not use generic promotional filler, unsupported superlatives, or claims based on the category.',
            'For CTA, use only "Explore verified details" or "View verified information", or leave it empty. Never invent a booking, ordering, calling, or reservation action.',
            'The display name may be used as the hero title only; it is not evidence for other claims.',
            'Display name: '.json_encode($verifiedName ?? $business->name, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'Verified facts: '.json_encode($facts->map(fn ($fact) => ['field' => $fact->field, 'value' => $fact->value])->all(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);
        $response = Http::timeout(30)->retry(2, 1000)->post('https://generativelanguage.googleapis.com/v1beta/models/'.config('services.gemini.model').':generateContent?key='.$key, [
            'contents' => [['parts' => [['text' => $prompt]]]],
            'generationConfig' => [
                'responseMimeType' => 'application/json',
                'responseJsonSchema' => [
                    'type' => 'object',
                    'required' => ['sections'],
                    'properties' => ['sections' => ['type' => 'array', 'items' => $sectionSchema]],
                ],
            ],
        ]);
        if (! $response->successful()) {
            throw new \RuntimeException('Gemini request failed.');
        }

        $responseText = $response->json('candidates.0.content.parts.0.text');
        if (! is_string($responseText)) {
            throw new \RuntimeException('Gemini returned an invalid website structure.');
        }
        $json = json_decode($responseText, true, 512, JSON_THROW_ON_ERROR);
        if (! isset($json['sections']) || ! is_array($json['sections'])) {
            throw new \RuntimeException('Gemini returned an invalid website structure.');
        }

        $sections = [];
        foreach ($json['sections'] as $section) {
            if (! is_array($section) || ! in_array($section['key'] ?? null, $sectionKeys, true)) {
                continue;
            }

            $keyName = $section['key'];
            $references = $section['fact_refs'] ?? null;
            if (! is_array($references) || ! is_string($section['title'] ?? null) || ! is_string($section['body'] ?? null)) {
                continue;
            }

            $factReferences = array_values(array_intersect(
                array_unique(array_filter($references, 'is_string')),
                $fields,
            ));
            if ($factReferences === []) {
                continue;
            }

            $title = mb_substr(trim($section['title']), 0, 120);
            $body = mb_substr(trim($section['body']), 0, 2000);
            if ($title === '' || $body === '') {
                continue;
            }
            if ($keyName === 'hero') {
                $title = $verifiedName ?: $business->name;
            }

            $sections[$keyName] = [
                'key' => $keyName,
                'title' => $title,
                'body' => $body,
                'cta' => in_array($section['cta'] ?? null, $ctaLabels, true) ? $section['cta'] : null,
                'layout' => in_array($section['layout'] ?? null, $layouts, true) ? $section['layout'] : 'editorial',
                'fact_refs' => $factReferences,
            ];
        }

        if ($sections === []) {
            throw new \RuntimeException('Gemini returned no content linked to verified facts.');
        }

        return array_values($sections);
    }

    public function regenerate(Business $business, string $key): array
    {
        foreach ($this->generate($business) as $section) {
            if (($section['key'] ?? null) === $key) {
                return $section;
            }
        }

        throw new \RuntimeException('Gemini did not return the requested section.');
    }
}
