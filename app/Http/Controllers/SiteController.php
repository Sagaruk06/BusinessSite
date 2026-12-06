<?php

namespace App\Http\Controllers;

use App\Jobs\RegenerateWebsiteSection;
use App\Models\GeneratedSite;
use App\Models\WebsiteSection;
use Illuminate\Http\Request;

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
        $section->update(['content' => array_merge($section->content, $data), 'is_user_edited' => true]);

        return back()->with('status', 'Section saved.');
    }

    public function publish(Request $r, GeneratedSite $site)
    {
        $this->owned($r, $site);
        abort_if($site->sections()->doesntExist(), 422, 'Generate sections before publishing.');
        $site->update(['status' => 'published', 'published_at' => now()]);

        return back()->with('status', 'Website published.');
    }

    public function regenerate(Request $r, GeneratedSite $site, WebsiteSection $section)
    {
        $this->owned($r, $site);
        abort_unless($section->generated_site_id === $site->id, 404);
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

        return view('sites.public', ['site' => $site->load('business', 'sections')]);
    }

    private function owned(Request $r, GeneratedSite $s): void
    {
        abort_unless($s->business->user_id === $r->user()->id, 403);
    }
}
