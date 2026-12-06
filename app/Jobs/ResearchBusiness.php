<?php

namespace App\Jobs;

use App\Models\Business;
use App\Services\ResearchService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ResearchBusiness implements ShouldQueue
{
    use Queueable;

    public $tries = 3;

    public function __construct(public int $businessId) {}

    public function handle(ResearchService $service): void
    {
        $service->collect(Business::findOrFail($this->businessId));
    }
}
