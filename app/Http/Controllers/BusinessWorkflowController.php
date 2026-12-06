<?php

namespace App\Http\Controllers;

use App\Models\GeneratedSite;
use Illuminate\Http\Request;

class BusinessWorkflowController extends Controller
{
    public function uploads(Request $request)
    {
        return $this->businesses($request, 'PDF and image uploads', 'Choose a business to add private documents and image references.', 'businesses.uploads');
    }

    public function research(Request $request)
    {
        return $this->businesses($request, 'Website research', 'Choose a business to submit official websites, social links and Google Business listing URLs.', 'businesses.research.page');
    }

    public function generation(Request $request)
    {
        return $this->businesses($request, 'AI website generation', 'Choose a business to review verified facts and create an evidence-led website draft.', 'businesses.generation');
    }

    public function editing(Request $request)
    {
        $sites = GeneratedSite::query()
            ->whereHas('business', fn ($query) => $query->where('user_id', $request->user()->id))
            ->with('business')
            ->withCount('sections')
            ->latest()
            ->paginate(12);

        return view('workflows.editing', compact('sites'));
    }

    public function publishing(Request $request)
    {
        $sites = GeneratedSite::query()
            ->whereHas('business', fn ($query) => $query->where('user_id', $request->user()->id))
            ->with('business')
            ->latest()
            ->paginate(12);

        return view('workflows.publishing', compact('sites'));
    }

    private function businesses(Request $request, string $title, string $description, string $actionRoute)
    {
        return view('workflows.businesses', [
            'title' => $title,
            'description' => $description,
            'actionRoute' => $actionRoute,
            'businesses' => $request->user()->businesses()->withCount(['facts', 'sites'])->latest()->paginate(12),
        ]);
    }
}
