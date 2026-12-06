<?php

namespace App\Jobs;

use App\Models\Business;
use App\Services\GeminiWebsiteService;
use App\Services\WebsiteThemeService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use RuntimeException;
use Throwable;

class GenerateBusinessWebsite implements ShouldQueue
{
    use Queueable;

    public $tries = 2;

    public function __construct(public int $businessId) {}

    public function handle(GeminiWebsiteService $service, WebsiteThemeService $themes): void
    {
        $business = Business::findOrFail($this->businessId);
        $site = $business->sites()->firstOrCreate(
            ['slug' => $business->slug],
            ['template' => $themes->category($business)],
        );
        if ($site->status === 'published') {
            throw new RuntimeException('Published websites cannot be regenerated.');
        }
        $site->update(['generation_metadata' => array_merge($site->generation_metadata ?? [], [
            'status' => 'generating',
            'updated_at' => now()->toIso8601String(),
        ])]);
        if ($site->template !== $themes->category($business)) {
            $site->update(['template' => $themes->category($business)]);
        }
        foreach ($service->generate($business) as $i => $section) {
            $existing = $site->sections()->where('key', $section['key'])->first();
            if ($existing?->is_user_edited) {
                continue;
            }

            $section['fact_reviewed'] = false;
            $site->sections()->updateOrCreate(['key' => $section['key']], ['position' => $i, 'content' => $section, 'is_user_edited' => false]);
        }
        $site->update(['generation_metadata' => array_merge($site->generation_metadata ?? [], [
            'status' => 'complete',
            'updated_at' => now()->toIso8601String(),
        ])]);
    }

    public function failed(?Throwable $exception): void
    {
        $business = Business::find($this->businessId);
        $site = $business?->sites()->where('slug', $business->slug)->first();
        if (! $site || $site->status === 'published') {
            return;
        }

        $site->update(['generation_metadata' => array_merge($site->generation_metadata ?? [], [
            'status' => 'failed',
            'updated_at' => now()->toIso8601String(),
            'message' => 'Generation failed. Check Gemini configuration and the queue worker before retrying.',
        ])]);
    }
}
