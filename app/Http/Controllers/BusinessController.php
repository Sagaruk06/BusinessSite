<?php

namespace App\Http\Controllers;

use App\Jobs\ExtractBusinessFile;
use App\Jobs\GenerateBusinessWebsite;
use App\Jobs\ResearchBusiness;
use App\Models\Business;
use App\Models\BusinessFact;
use App\Services\BusinessFactReviewService;
use App\Services\WebsiteThemeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class BusinessController extends Controller
{
    public function index(Request $r)
    {
        return view('businesses.index', ['businesses' => $r->user()->businesses()->latest()->paginate(12)]);
    }

    public function create(Request $r)
    {
        $selectedTemplate = collect(config('homepage-templates.templates'))
            ->firstWhere('slug', $r->query('template'));

        return view('businesses.form', [
            'business' => new Business,
            'categories' => app(WebsiteThemeService::class)->options(),
            'selectedCategory' => $selectedTemplate['business_category'] ?? null,
            'selectedTemplate' => $selectedTemplate,
        ]);
    }

    public function store(Request $r)
    {
        $data = $this->validateBusiness($r);
        if ($r->user()->businesses()->whereRaw('LOWER(name) = ?', [mb_strtolower($data['name'])])->where('city', $data['city'] ?? null)->exists()) {
            return back()->withErrors(['name' => 'A matching business already exists. Review it to avoid merging duplicate identities.'])->withInput();
        }
        $data['slug'] = $this->slug($r->user()->id, $data['name']);
        $business = $r->user()->businesses()->create($data);
        $this->files($r, $business);

        return redirect()->route('businesses.show', $business)->with('status', 'Business saved. Add evidence or research before publishing.');
    }

    public function show(Request $r, Business $business)
    {
        $this->owned($r, $business);

        return view('businesses.show', ['business' => $business->load(['sources', 'files', 'facts.source', 'sites.sections'])]);
    }

    public function uploads(Request $r, Business $business)
    {
        $this->owned($r, $business);

        return view('businesses.uploads', [
            'business' => $business,
            'files' => $business->files()->with('source')->latest()->get(),
        ]);
    }

    public function storeUploads(Request $r, Business $business)
    {
        $this->owned($r, $business);
        $r->validate([
            'uploads' => 'required|array|min:1|max:10',
            'uploads.*' => 'required|file|mimes:pdf,jpg,jpeg,png,webp|max:10240',
        ]);
        $this->files($r, $business);

        if ($r->expectsJson()) {
            return response()->json([
                'message' => 'Files uploaded. PDF text extraction is queued; images are retained as business references.',
                'redirect' => route('businesses.uploads', $business),
            ], 201);
        }

        return redirect()->route('businesses.uploads', $business)->with('status', 'Files uploaded. PDF text extraction has been queued.');
    }

    public function generationPage(Request $r, Business $business)
    {
        $this->owned($r, $business);

        return view('businesses.generation', [
            'business' => $business->load(['facts.source', 'files.source', 'sites']),
            'site' => $business->sites()->latest()->first(),
            'geminiConfigured' => filled(config('services.gemini.key')),
        ]);
    }

    public function researchPage(Request $r, Business $business)
    {
        $this->owned($r, $business);

        return view('businesses.research', [
            'business' => $business->load(['sources', 'facts.source', 'files']),
            'searchConfigured' => filled(config('services.search.key')) && filled(config('services.search.engine_id')),
        ]);
    }

    public function edit(Request $r, Business $business)
    {
        $this->owned($r, $business);

        return view('businesses.form', [
            'business' => $business,
            'categories' => app(WebsiteThemeService::class)->options(),
            'selectedCategory' => null,
            'selectedTemplate' => null,
        ]);
    }

    public function update(Request $r, Business $business)
    {
        $this->owned($r, $business);
        $business->update($this->validateBusiness($r, $business));
        $this->files($r, $business);

        return back()->with('status', 'Business updated.');
    }

    public function research(Request $r, Business $business)
    {
        $this->owned($r, $business);
        $links = $r->validate([
            'website_url' => 'sometimes|nullable|url|max:2048',
            'google_business_url' => 'sometimes|nullable|url|max:2048',
            'social_links' => 'sometimes|nullable|array',
            'social_links.*' => 'nullable|url|max:2048',
        ]);
        if ($links !== []) {
            $business->update($links);
        }
        ResearchBusiness::dispatch($business->id);

        return redirect()->route('businesses.research.page', $business)
            ->with('status', 'Research queued. Unavailable sources and their reasons will be recorded.');
    }

    public function generate(Request $r, Business $business)
    {
        $this->owned($r, $business);
        if (! $business->facts()->where('status', 'verified')->exists()) {
            return redirect()->route('businesses.generation', $business)
                ->withErrors(['generation' => 'Verify at least one fact before generating a website.']);
        }
        if (! $business->facts()->where('field', 'business_name')->where('status', 'verified')->exists()) {
            return redirect()->route('businesses.research.page', $business)
                ->withErrors(['generation' => 'Verify the business name before generating a website.']);
        }
        if (app(BusinessFactReviewService::class)->conflicts($business->facts()->get())->isNotEmpty()) {
            return redirect()->route('businesses.research.page', $business)
                ->withErrors(['generation' => 'Conflicting facts must be clarified and resolved before generation.']);
        }
        if (! filled(config('services.gemini.key'))) {
            return redirect()->route('businesses.generation', $business)
                ->withErrors(['generation' => 'AI generation is unavailable because Gemini is not configured. Verified facts and existing websites are unchanged.']);
        }
        if ($business->sites()->where('status', 'published')->exists()) {
            return redirect()->route('businesses.generation', $business)
                ->withErrors(['generation' => 'This business already has a published website. Edit its sections to make changes; generation will not overwrite a published site.']);
        }

        $site = $business->sites()->firstOrCreate(
            ['slug' => $business->slug],
            ['template' => app(WebsiteThemeService::class)->category($business)],
        );
        $site->update(['generation_metadata' => array_merge($site->generation_metadata ?? [], [
            'status' => 'queued',
            'updated_at' => now()->toIso8601String(),
        ])]);
        GenerateBusinessWebsite::dispatch($business->id);

        return redirect()->route('businesses.generation', $business)
            ->with('status', 'Website generation queued from verified facts only.');
    }

    public function reviewFact(Request $r, Business $business, BusinessFact $fact)
    {
        $this->owned($r, $business);
        abort_unless($fact->business_id === $business->id, 404);
        $status = $r->validate(['status' => 'required|in:verified,rejected'])['status'];
        $facts = $business->facts()->get();
        $review = app(BusinessFactReviewService::class);
        $conflicted = $review->factIsConflicted($facts, $fact->id);

        if ($status === 'verified' && $conflicted) {
            return back()->withErrors(['fact' => 'Ask the business owner to clarify this conflict. Reject incorrect values before approving the confirmed fact.']);
        }

        $allowedStatuses = $fact->status === 'candidate'
            ? ['candidate']
            : ($fact->status === 'verified' && $status === 'rejected' && $conflicted ? ['verified'] : []);
        $updated = $allowedStatuses === []
            ? 0
            : $business->facts()->whereKey($fact->id)->whereIn('status', $allowedStatuses)->update(['status' => $status]);
        abort_unless($updated === 1, 409);

        return back()->with('status', 'Fact review saved.');
    }

    public function clarifyFact(Request $r, Business $business)
    {
        $this->owned($r, $business);
        $review = app(BusinessFactReviewService::class);
        $conflicts = $review->conflicts($business->facts()->get());
        $data = $r->validate([
            'conflict_key' => ['required', 'string', Rule::in($conflicts->keys()->all())],
            'clarification' => 'required|string|max:1000',
        ]);
        abort_unless($conflicts->has($data['conflict_key']), 422);
        $field = $conflicts->get($data['conflict_key'])->first()->field;

        DB::transaction(function () use ($r, $business, $field, $data): void {
            $source = $business->sources()->create([
                'type' => 'owner_clarification',
                'status' => 'extracted',
                'extracted_text' => $data['clarification'],
                'metadata' => ['field' => $field, 'submitted_by' => $r->user()->id],
            ]);
            $business->facts()->create([
                'business_source_id' => $source->id,
                'field' => $field,
                'value' => $data['clarification'],
                'status' => 'candidate',
            ]);
        });

        return back()->with('status', 'Owner clarification recorded as a candidate. Compare it with the cited sources, reject incorrect values, and verify only after confirmation.');
    }

    private function validateBusiness(Request $r, ?Business $business = null): array
    {
        $data = $r->validate([
            'name' => 'required|string|max:150',
            'category' => ['nullable', 'string', Rule::in(array_keys(app(WebsiteThemeService::class)->options()))],
            'city' => 'nullable|string|max:100',
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'website_url' => 'nullable|url|max:2048',
            'google_business_url' => 'nullable|url|max:2048',
            'social_links' => 'nullable|array',
            'social_links.*' => 'nullable|url|max:2048',
            'uploads' => 'nullable|array|max:10',
            'uploads.*' => 'file|mimes:pdf,jpg,jpeg,png,webp|max:10240',
        ]);
        $category = $data['category'] ?? data_get($business?->profile, 'category', config('website-themes.default'));
        unset($data['category']);
        $data['profile'] = array_merge($business?->profile ?? [], ['category' => $category]);

        return $data;
    }

    private function files(Request $r, Business $b): void
    {
        foreach ($r->file('uploads', []) as $file) {
            $path = $file->store("businesses/{$b->id}", 'local');
            $mimeType = $file->getMimeType();
            $isPdf = $mimeType === 'application/pdf';
            $source = $b->sources()->create([
                'type' => $isPdf ? 'upload_pdf' : 'upload_image',
                'status' => $isPdf ? 'pending' : 'submitted',
            ]);
            $stored = $b->files()->create([
                'business_source_id' => $source->id,
                'path' => $path,
                'disk' => 'local',
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $mimeType,
                'size' => $file->getSize(),
                'kind' => str_starts_with($mimeType, 'image/') ? 'photo' : 'document',
            ]);
            if ($isPdf) {
                ExtractBusinessFile::dispatch($stored->id);
            }
        }
    }

    private function slug(int $id, string $name): string
    {
        return Str::slug($name).'-'.$id.'-'.Str::lower(Str::random(5));
    }

    private function owned(Request $r, Business $b): void
    {
        abort_unless($b->user_id === $r->user()->id, 403);
    }
}
