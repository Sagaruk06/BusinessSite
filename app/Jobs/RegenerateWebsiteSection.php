<?php

namespace App\Jobs;

use App\Models\WebsiteSection;
use App\Services\GeminiWebsiteService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class RegenerateWebsiteSection implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public function __construct(public int $sectionId) {}

    public function handle(GeminiWebsiteService $service): void
    {
        $section = WebsiteSection::with('site.business')->findOrFail($this->sectionId);
        $section->update([
            'content' => $service->regenerate($section->site->business, $section->key),
            'is_user_edited' => false,
        ]);
    }
}
