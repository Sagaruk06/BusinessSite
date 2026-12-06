<?php

namespace App\Jobs;

use App\Models\Business;
use App\Services\GeminiWebsiteService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class GenerateBusinessWebsite implements ShouldQueue
{
    use Queueable;

    public $tries = 2;

    public function __construct(public int $businessId) {}

    public function handle(GeminiWebsiteService $service): void
    {
        $business = Business::findOrFail($this->businessId);
        $site = $business->sites()->firstOrCreate(['slug' => $business->slug], ['template' => 'classic']);
        foreach ($service->generate($business) as $i => $section) {
            $site->sections()->updateOrCreate(['key' => $section['key']], ['position' => $i, 'content' => $section, 'is_user_edited' => false]);
        }
    }
}
