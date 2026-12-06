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
        $facts = $business->facts()->where('status', 'verified')->get(['field', 'value'])->map(fn ($f) => "{$f->field}: {$f->value}")->all();
        $prompt = 'Create JSON only: {"sections":[{"key":"hero","title":"","body":"","cta":""}]}. Create sections hero, about, services, contact. Use only these verified facts; say nothing for unknown fields. Do not invent claims, prices, awards, addresses or contacts. Facts: '.json_encode($facts);
        $response = Http::timeout(30)->retry(2, 1000)->post('https://generativelanguage.googleapis.com/v1beta/models/'.config('services.gemini.model').':generateContent?key='.$key, ['contents' => [['parts' => [['text' => $prompt]]]], 'generationConfig' => ['responseMimeType' => 'application/json', 'responseJsonSchema' => ['type' => 'object', 'required' => ['sections'], 'properties' => ['sections' => ['type' => 'array', 'items' => ['type' => 'object', 'required' => ['key', 'title', 'body'], 'properties' => ['key' => ['type' => 'string'], 'title' => ['type' => 'string'], 'body' => ['type' => 'string'], 'cta' => ['type' => 'string']]]]]]]]);
        if (! $response->successful()) {
            throw new \RuntimeException('Gemini request failed.');
        }
        $json = json_decode($response->json('candidates.0.content.parts.0.text'), true, 512, JSON_THROW_ON_ERROR);
        if (! isset($json['sections']) || ! is_array($json['sections'])) {
            throw new \RuntimeException('Gemini returned an invalid website structure.');
        }

        return $json['sections'];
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
