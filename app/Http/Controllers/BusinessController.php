<?php

namespace App\Http\Controllers;

use App\Jobs\ExtractBusinessFile;
use App\Jobs\GenerateBusinessWebsite;
use App\Jobs\ResearchBusiness;
use App\Models\Business;
use App\Models\BusinessFact;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class BusinessController extends Controller
{
    public function index(Request $r)
    {
        return view('businesses.index', ['businesses' => $r->user()->businesses()->latest()->paginate(12)]);
    }

    public function create()
    {
        return view('businesses.form', ['business' => new Business]);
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

    public function edit(Request $r, Business $business)
    {
        $this->owned($r, $business);

        return view('businesses.form', compact('business'));
    }

    public function update(Request $r, Business $business)
    {
        $this->owned($r, $business);
        $business->update($this->validateBusiness($r));
        $this->files($r, $business);

        return back()->with('status', 'Business updated.');
    }

    public function research(Request $r, Business $business)
    {
        $this->owned($r, $business);
        ResearchBusiness::dispatch($business->id);

        return back()->with('status', 'Research queued. Unavailable sources will be recorded.');
    }

    public function generate(Request $r, Business $business)
    {
        $this->owned($r, $business);
        GenerateBusinessWebsite::dispatch($business->id);

        return back()->with('status', 'Website generation queued from verified facts only.');
    }

    public function reviewFact(Request $r, Business $business, BusinessFact $fact)
    {
        $this->owned($r, $business);
        abort_unless($fact->business_id === $business->id, 404);
        $fact->update($r->validate(['status' => 'required|in:verified,rejected']));

        return back()->with('status', 'Fact review saved.');
    }

    private function validateBusiness(Request $r): array
    {
        return $r->validate(['name' => 'required|string|max:150', 'city' => 'nullable|string|max:100', 'phone' => 'nullable|string|max:50', 'email' => 'nullable|email|max:255', 'website_url' => 'nullable|url|max:2048', 'google_business_url' => 'nullable|url|max:2048', 'social_links' => 'nullable|array', 'social_links.*' => 'nullable|url|max:2048', 'uploads.*' => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp|max:10240']);
    }

    private function files(Request $r, Business $b): void
    {
        foreach ($r->file('uploads', []) as $file) {
            $path = $file->store("businesses/{$b->id}", 'local');
            $source = $b->sources()->create(['type' => $file->getMimeType() === 'application/pdf' ? 'upload_pdf' : 'upload_image', 'status' => 'pending']);
            $stored = $b->files()->create(['business_source_id' => $source->id, 'path' => $path, 'disk' => 'local', 'original_name' => $file->getClientOriginalName(), 'mime_type' => $file->getMimeType(), 'size' => $file->getSize(), 'kind' => str_starts_with($file->getMimeType(), 'image/') ? 'photo' : 'document']);
            if ($file->getMimeType() === 'application/pdf') {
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
