<?php

namespace App\Console\Commands;

use App\Jobs\GenerateBusinessWebsite;
use App\Jobs\RegenerateWebsiteSection;
use App\Models\Business;
use App\Models\GeneratedSite;
use App\Services\GeminiWebsiteService;
use Illuminate\Console\Command;

class VerifyGemini extends Command
{
    protected $signature = 'businesssite:verify-gemini {slug=blue-tokai-demo} {--queue : Queue generation instead of calling Gemini directly} {--regenerate : Queue one section regeneration} {--status : Show safe site status}';

    protected $description = 'Verify Gemini connectivity or queue an evidence-backed website generation job.';

    public function handle(GeminiWebsiteService $gemini): int
    {
        $business = Business::where('slug', $this->argument('slug'))->firstOrFail();

        if ($this->option('status')) {
            $site = GeneratedSite::where('slug', $business->slug)->firstOrFail();
            $this->info('Site status: '.$site->status.'; sections: '.$site->sections()->count().'.');

            return self::SUCCESS;
        }

        if ($this->option('regenerate')) {
            $site = GeneratedSite::where('slug', $business->slug)->firstOrFail();
            RegenerateWebsiteSection::dispatch($site->sections()->orderBy('position')->firstOrFail()->id);
            $this->info('Section regeneration job queued.');

            return self::SUCCESS;
        }

        if ($this->option('queue')) {
            GenerateBusinessWebsite::dispatch($business->id);
            $this->info('Generation job queued.');

            return self::SUCCESS;
        }

        $sections = $gemini->generate($business);
        $this->info('Gemini connected; validated '.count($sections).' sections.');

        return self::SUCCESS;
    }
}
