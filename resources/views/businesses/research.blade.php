<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-xl font-semibold">Website research · {{ $business->name }}</h2>
            <a class="text-sm text-slate-600 underline" href="{{ route('businesses.show', $business) }}">Business evidence</a>
        </div>
    </x-slot>
    @php
        $candidates = $business->facts->where('status', 'candidate');
        $conflicts = app(\App\Services\BusinessFactReviewService::class)->conflicts($business->facts);
        $conflictingFactIds = $conflicts->flatten(1)->pluck('id');
        $filesBySource = $business->files->keyBy('business_source_id');
    @endphp
    <main class="mx-auto max-w-6xl space-y-6 p-6">
        @if(session('status'))
            <p class="rounded bg-emerald-50 p-3 text-sm text-emerald-800" role="status">{{ session('status') }}</p>
        @endif
        @if($errors->any())
            <div class="rounded bg-red-50 p-3 text-sm text-red-800" role="alert"><ul class="list-inside list-disc">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif
        <section class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
            <h3 class="font-semibold text-slate-900">Submit source links</h3>
            <p class="mt-1 text-sm text-slate-600">Research is queued. Sources may block automated access; those outcomes and their source URLs are recorded for review.</p>
            @unless($searchConfigured)
                <p class="mt-4 rounded bg-amber-50 p-3 text-sm text-amber-900">The optional web-search provider is not configured. Research will process the links you submit; no search-provider credentials are displayed here.</p>
            @endunless
            <form class="mt-5 space-y-4" method="POST" action="{{ route('businesses.research', $business) }}">
                @csrf
                <label class="block text-sm font-medium text-slate-700">Official website URL
                    <input class="mt-1 w-full rounded border-slate-300" type="url" name="website_url" value="{{ old('website_url', $business->website_url) }}" placeholder="https://example.com">
                </label>
                <label class="block text-sm font-medium text-slate-700">Google Business listing URL
                    <input class="mt-1 w-full rounded border-slate-300" type="url" name="google_business_url" value="{{ old('google_business_url', $business->google_business_url) }}" placeholder="https://maps.google.com/...">
                </label>
                <div class="grid gap-4 sm:grid-cols-3">
                    @foreach(['instagram' => 'Instagram', 'facebook' => 'Facebook', 'linkedin' => 'LinkedIn'] as $key => $label)
                        <label class="block text-sm font-medium text-slate-700">{{ $label }} URL
                            <input class="mt-1 w-full rounded border-slate-300" type="url" name="social_links[{{ $key }}]" value="{{ old('social_links.'.$key, data_get($business->social_links, $key)) }}" placeholder="https://">
                        </label>
                    @endforeach
                </div>
                <button class="rounded bg-slate-900 px-4 py-2 text-sm font-medium text-white">Save links and research</button>
            </form>
        </section>

        <section class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
            <h3 class="font-semibold text-slate-900">Source results</h3>
            <ul class="mt-3 space-y-3">
                @forelse($business->sources->sortByDesc('created_at') as $source)
                    <li class="rounded border border-slate-200 p-3 text-sm">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="font-medium">{{ $filesBySource->get($source->id)?->original_name ?? ucfirst(str_replace('_', ' ', $source->type)) }}</span>
                            <span class="rounded-full bg-slate-100 px-3 py-1 text-xs">{{ ucfirst($source->status) }}</span>
                        </div>
                        @if($source->url)
                            <a class="mt-2 block break-all text-slate-700 underline" href="{{ $source->url }}" target="_blank" rel="noopener noreferrer">{{ $source->url }}</a>
                        @endif
                        @if($source->status === 'unavailable')
                            <p class="mt-2 text-slate-600">{{ data_get($source->metadata, 'reason', 'The source could not be retrieved.') }}</p>
                        @elseif($source->status === 'pending')
                            <p class="mt-2 text-slate-600">Waiting for the queue worker to process this source.</p>
                        @endif
                    </li>
                @empty
                    <li class="text-sm text-slate-500">No research sources have been submitted yet.</li>
                @endforelse
            </ul>
        </section>

        <section class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
            <h3 class="font-semibold text-slate-900">Extracted facts and review</h3>
            <p class="mt-1 text-sm text-slate-600">Candidate facts are never approved automatically. Review each value and its evidence before generation.</p>
            @if($conflicts->isNotEmpty())
                <div class="mt-4 space-y-4 rounded border border-amber-300 bg-amber-50 p-4 text-sm text-amber-950" role="alert">
                    <p class="font-semibold">Conflicting values require clarification.</p>
                    <p>Ask the business owner to confirm the correct value. Generation and publishing are blocked until every conflict is resolved. If you record a clarification, it remains a candidate until you review it.</p>
                    @foreach($conflicts as $conflictKey => $facts)
                        <div class="rounded border border-amber-200 bg-white p-3">
                            <p class="font-medium">{{ \Illuminate\Support\Str::headline($facts->first()->field) }} — compare each value and source:</p>
                            <ul class="mt-2 list-inside list-disc">
                                @foreach($facts as $conflictingFact)
                                    <li>{{ $conflictingFact->value }} <span class="text-slate-500">({{ ucfirst($conflictingFact->status) }})</span></li>
                                @endforeach
                            </ul>
                            <form method="POST" action="{{ route('businesses.facts.clarify', $business) }}" class="mt-3 space-y-2">
                                @csrf
                                <input type="hidden" name="conflict_key" value="{{ $conflictKey }}">
                                <label class="block font-medium" for="clarification-{{ \Illuminate\Support\Str::slug($conflictKey) }}">Exact value the business owner confirmed</label>
                                <textarea id="clarification-{{ \Illuminate\Support\Str::slug($conflictKey) }}" name="clarification" class="w-full rounded border-slate-300" rows="2" maxlength="1000" required></textarea>
                                <button class="rounded border border-amber-800 px-3 py-1 font-medium">Record owner clarification</button>
                            </form>
                        </div>
                    @endforeach
                </div>
            @endif
            <ul class="mt-4 space-y-3">
                @forelse($business->facts->sortBy('field') as $fact)
                    <li class="rounded border border-slate-200 p-3 text-sm">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <p><strong>{{ \Illuminate\Support\Str::headline($fact->field) }}:</strong> {{ $fact->value }}</p>
                            <span class="rounded-full bg-slate-100 px-3 py-1 text-xs">{{ ucfirst($fact->status) }}</span>
                        </div>
                        @if($conflictingFactIds->contains($fact->id))
                            <p class="mt-2 text-amber-800">This value conflicts with other active evidence. Do not approve it until the business owner has clarified which value is correct.</p>
                        @endif
                        @if($fact->source?->url)
                            <p class="mt-2 break-all text-slate-600">Source: <a class="underline" href="{{ $fact->source->url }}" target="_blank" rel="noopener noreferrer">{{ $fact->source->url }}</a></p>
                        @elseif($filesBySource->has($fact->business_source_id))
                            <p class="mt-2 text-slate-600">Evidence file: {{ $filesBySource->get($fact->business_source_id)->original_name }}</p>
                        @elseif($fact->source)
                            <p class="mt-2 text-slate-600">Evidence: {{ ucfirst(str_replace('_', ' ', $fact->source->type)) }}</p>
                        @endif
                        @if($fact->status === 'candidate')
                            <div class="mt-3 flex gap-3">
                                @unless($conflictingFactIds->contains($fact->id))
                                    <form method="POST" action="{{ route('businesses.facts.review', [$business, $fact]) }}">
                                        @csrf @method('PATCH')
                                        <input type="hidden" name="status" value="verified">
                                        <button class="text-sm font-medium underline">Approve fact</button>
                                    </form>
                                @endunless
                                <form method="POST" action="{{ route('businesses.facts.review', [$business, $fact]) }}">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="status" value="rejected">
                                    <button class="text-sm font-medium underline">Reject fact</button>
                                </form>
                            </div>
                        @elseif($conflictingFactIds->contains($fact->id) && $fact->status === 'verified')
                            <form method="POST" action="{{ route('businesses.facts.review', [$business, $fact]) }}" class="mt-3">
                                @csrf @method('PATCH')
                                <input type="hidden" name="status" value="rejected">
                                <button class="text-sm font-medium underline">Reject incorrect verified value</button>
                            </form>
                        @endif
                    </li>
                @empty
                    <li class="text-sm text-slate-500">Research results will appear here after the queue worker processes submitted sources.</li>
                @endforelse
            </ul>
        </section>
    </main>
</x-app-layout>
