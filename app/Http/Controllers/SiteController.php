<?php

namespace App\Http\Controllers;

use App\Jobs\RegenerateWebsiteSection;
use App\Models\BusinessFile;
use App\Models\GeneratedSite;
use App\Models\WebsiteSection;
use App\Services\BusinessFactReviewService;
use App\Services\WebsiteThemeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SiteController extends Controller
{
    public function edit(Request $r, GeneratedSite $site)
    {
        $this->owned($r, $site);

        return view('sites.edit', ['site' => $site->load('sections', 'business')]);
    }

    public function section(Request $r, GeneratedSite $site, WebsiteSection $section)
    {
        $this->owned($r, $site);
        abort_unless($section->generated_site_id === $site->id, 404);
        $data = $r->validate(['title' => 'nullable|string|max:160', 'body' => 'nullable|string|max:5000', 'cta' => 'nullable|string|max:100']);
        $section->update([
            'content' => array_merge($section->content, $data, ['fact_reviewed' => false]),
            'is_user_edited' => true,
        ]);

        return back()->with('status', 'Section saved.');
    }

    public function reviewSection(Request $r, GeneratedSite $site, WebsiteSection $section)
    {
        $this->owned($r, $site);
        abort_unless($section->generated_site_id === $site->id, 404);
        $r->validate([
            'confirm_verified' => 'required|accepted',
        ]);

        $facts = $site->business->facts()->get();
        $review = app(BusinessFactReviewService::class);
        if ($review->conflicts($facts)->isNotEmpty()) {
            return back()->withErrors(['review' => 'Ask the business owner to resolve conflicting facts before approving website content.']);
        }
        if (! $review->referencesAreVerified($facts, data_get($section->content, 'fact_refs'))) {
            return back()->withErrors(['review' => 'This section must cite currently verified facts before it can be approved.']);
        }

        $section->update(['content' => array_merge($section->content, ['fact_reviewed' => true])]);

        return back()->with('status', 'Section approved for publication after fact review.');
    }

    public function publish(Request $r, GeneratedSite $site)
    {
        $this->owned($r, $site);
        $facts = $site->business->facts()->get();
        $review = app(BusinessFactReviewService::class);
        abort_unless($facts->contains(fn ($fact): bool => $fact->field === 'business_name' && $fact->status === 'verified'), 422, 'Verify the business name before publishing.');
        abort_unless($review->conflicts($facts)->isEmpty(), 422, 'Resolve conflicting facts before publishing.');

        $sections = $site->sections()->get();
        $hasContent = $sections->contains(fn (WebsiteSection $section): bool => $this->hasContent($section));
        abort_unless($hasContent, 422, 'Add content to at least one section before publishing.');
        abort_unless($sections->every(function (WebsiteSection $section) use ($facts, $review): bool {
            if (! $this->hasContent($section)) {
                return true;
            }

            return data_get($section->content, 'fact_reviewed', true) === true
                && $review->referencesAreVerified($facts, data_get($section->content, 'fact_refs'));
        }), 422, 'Review each section and confirm its content is supported by verified facts before publishing.');
        $site->update(['status' => 'published', 'published_at' => now()]);

        return back()->with('status', 'Website published.');
    }

    private function hasContent(WebsiteSection $section): bool
    {
        return collect(['title', 'body', 'cta'])->contains(
            fn (string $field): bool => filled(data_get($section->content, $field)),
        );
    }

    public function regenerate(Request $r, GeneratedSite $site, WebsiteSection $section)
    {
        $this->owned($r, $site);
        abort_unless($section->generated_site_id === $site->id, 404);
        if ($site->status === 'published') {
            return back()->withErrors(['generation' => 'Unpublish the website before regenerating a public section.']);
        }
        if (app(BusinessFactReviewService::class)->conflicts($site->business->facts()->get())->isNotEmpty()) {
            return back()->withErrors(['generation' => 'Resolve conflicting facts before regenerating a section.']);
        }
        if (! $site->business->facts()->where('status', 'verified')->exists()) {
            return back()->withErrors(['generation' => 'Verify at least one fact before regenerating a section.']);
        }
        if (! filled(config('services.gemini.key'))) {
            return back()->withErrors(['generation' => 'Section regeneration is unavailable because Gemini is not configured.']);
        }
        RegenerateWebsiteSection::dispatch($section->id);

        return back()->with('status', 'Section regeneration queued. This explicitly replaces the current section.');
    }

    public function unpublish(Request $r, GeneratedSite $site)
    {
        $this->owned($r, $site);
        $site->update(['status' => 'draft', 'published_at' => null]);

        return back()->with('status', 'Website unpublished.');
    }

    public function public(GeneratedSite $site)
    {
        abort_unless($site->status === 'published', 404);

        return $this->render($site, false);
    }

    public function preview(Request $r, GeneratedSite $site)
    {
        $this->owned($r, $site);

        return $this->render($site, true);
    }

    private function render(GeneratedSite $site, bool $preview)
    {
        $site->load(['business.facts.source', 'business.files.source', 'sections']);
        $business = $site->business;
        $verifiedFacts = $business->facts->where('status', 'verified')->values();
        $review = app(BusinessFactReviewService::class);
        $conflicts = $review->conflicts($business->facts);
        $verifiedBusinessName = $verifiedFacts->firstWhere('field', 'business_name')?->value;
        if (! $preview && (! filled($verifiedBusinessName) || $conflicts->isNotEmpty())) {
            abort(404);
        }
        $verifiedFields = $verifiedFacts->pluck('field')->all();
        $offeringFields = ['product', 'product_name', 'menu_item', 'menu', 'service', 'service_name', 'offering', 'specialty'];
        $contactFields = ['phone', 'email', 'address', 'street_address', 'city', 'location', 'opening_hours'];
        $hasVerifiedOfferings = (bool) array_intersect($verifiedFields, $offeringFields);
        $verifiedContactFacts = $verifiedFacts->filter(fn ($fact) => in_array($fact->field, $contactFields, true))->values();
        $sections = $site->sections->sortBy('position')->filter(function (WebsiteSection $section) use ($preview, $business, $verifiedFields, $hasVerifiedOfferings, $verifiedContactFacts, $review): bool {
            $content = $section->content ?? [];
            if (! collect(['title', 'body', 'cta'])->contains(fn (string $field): bool => filled(data_get($content, $field)))) {
                return false;
            }
            if ($preview) {
                return true;
            }
            if (data_get($content, 'fact_reviewed', true) !== true
                || ! $review->referencesAreVerified($business->facts, data_get($content, 'fact_refs'))) {
                return false;
            }

            if (in_array($section->key, ['products', 'services', 'menu'], true) && ! $hasVerifiedOfferings) {
                return false;
            }
            if ($section->key === 'contact' && $verifiedContactFacts->isEmpty()) {
                return false;
            }

            $references = data_get($content, 'fact_refs');
            if (is_array($references) && $references !== [] && array_intersect($references, $verifiedFields) === []) {
                return false;
            }

            return true;
        })->values();
        if (! $preview && $sections->isEmpty()) {
            abort(404);
        }

        $uploadedImages = $business->files
            ->filter(fn (BusinessFile $file): bool => $file->disk === 'local'
                && $file->kind === 'photo'
                && in_array($file->mime_type, ['image/jpeg', 'image/png', 'image/webp'], true)
                && $file->source?->type === 'upload_image'
                && Storage::disk('local')->exists($file->path))
            ->map(fn (BusinessFile $file): array => [
                'url' => $preview
                    ? route('sites.preview.image', [$site, $file])
                    : route('sites.public.image', [$site, $file]),
                'alt' => 'Business-provided image',
                'attribution' => 'Image supplied by the business',
            ])
            ->values();

        $verifiedSources = $verifiedFacts
            ->map(fn ($fact) => $fact->source)
            ->filter(fn ($source): bool => $source && $this->isSafeHttpUrl($source->url))
            ->unique('id')
            ->map(fn ($source): array => [
                'url' => $source->url,
                'label' => $source->type === 'official_website' ? 'Official website' : 'Evidence source',
            ])
            ->values();

        $sectionSources = $sections->mapWithKeys(function (WebsiteSection $section) use ($verifiedFacts): array {
            $references = data_get($section->content, 'fact_refs', []);
            $sources = $verifiedFacts
                ->filter(fn ($fact): bool => is_array($references) && in_array($fact->field, $references, true))
                ->map(fn ($fact) => $fact->source)
                ->filter(fn ($source): bool => $source && $this->isSafeHttpUrl($source->url))
                ->unique('id')
                ->map(fn ($source): array => [
                    'url' => $source->url,
                    'label' => $source->type === 'official_website' ? 'Official website' : 'Evidence source',
                ])
                ->values()
                ->all();

            return [$section->id => $sources];
        })->all();

        $verifiedWebsite = $verifiedFacts->first(fn ($fact): bool => in_array($fact->field, ['website', 'website_url'], true))?->value;
        if (! $this->isSafeHttpUrl($verifiedWebsite)) {
            $verifiedWebsite = null;
        }

        return view('sites.public', [
            'site' => $site,
            'businessName' => $verifiedBusinessName ?: $business->name,
            'theme' => app(WebsiteThemeService::class)->category($business),
            'sections' => $sections,
            'verifiedContactFacts' => $verifiedContactFacts,
            'verifiedSources' => $verifiedSources,
            'sectionSources' => $sectionSources,
            'verifiedWebsite' => $verifiedWebsite,
            'uploadedImages' => $uploadedImages,
            'preview' => $preview,
        ]);
    }

    public function publicImage(GeneratedSite $site, BusinessFile $file)
    {
        return $this->image($site, $file, false);
    }

    public function previewImage(Request $r, GeneratedSite $site, BusinessFile $file)
    {
        $this->owned($r, $site);

        return $this->image($site, $file, true);
    }

    private function image(GeneratedSite $site, BusinessFile $file, bool $preview)
    {
        abort_unless(($preview || $site->status === 'published') && $file->business_id === $site->business_id, 404);
        abort_unless(
            $file->disk === 'local'
                && $file->kind === 'photo'
                && in_array($file->mime_type, ['image/jpeg', 'image/png', 'image/webp'], true),
            404,
        );
        $file->loadMissing('source');
        abort_unless($file->source?->type === 'upload_image', 404);

        $disk = Storage::disk('local');
        abort_unless($disk->exists($file->path), 404);

        return $disk->response($file->path, basename($file->path), [
            'Content-Type' => $file->mime_type,
            'Content-Disposition' => 'inline',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=300',
        ]);
    }

    private function owned(Request $r, GeneratedSite $s): void
    {
        abort_unless($s->business->user_id === $r->user()->id, 403);
    }

    private function isSafeHttpUrl(?string $url): bool
    {
        $parts = $url ? parse_url($url) : false;

        return is_array($parts)
            && in_array($parts['scheme'] ?? null, ['http', 'https'], true)
            && ! empty($parts['host'])
            && ! isset($parts['user'])
            && ! isset($parts['pass']);
    }
}
