<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="text-xl font-semibold">{{ $business->name }}</h2>
            <a class="text-slate-600 underline" href="{{ route('businesses.edit', $business) }}">Edit</a>
        </div>
    </x-slot>

    @php
        $filesBySource = $business->files->keyBy('business_source_id');
        $factConflicts = app(\App\Services\BusinessFactReviewService::class)->conflicts($business->facts);
        $conflictingFactIds = $factConflicts->flatten(1)->pluck('id');
    @endphp

    <div class="mx-auto max-w-7xl space-y-6 p-6">
        @if(session('status'))
            <p class="rounded bg-emerald-50 p-3 text-emerald-800" role="status">{{ session('status') }}</p>
        @endif
        @if($errors->has('generation'))
            <p class="rounded bg-amber-50 p-3 text-amber-900" role="alert">{{ $errors->first('generation') }}</p>
        @endif
        @if($factConflicts->isNotEmpty())
            <p class="rounded border border-amber-300 bg-amber-50 p-3 text-amber-950" role="alert">
                Conflicting business facts need owner clarification before generation or publishing.
                <a class="font-semibold underline" href="{{ route('businesses.research.page', $business) }}">Review conflicts and record clarification</a>
            </p>
        @endif

        <div class="flex flex-wrap gap-3">
            <form method="POST" action="{{ route('businesses.research', $business) }}">
                @csrf
                <button class="rounded border px-4 py-2">Research sources</button>
            </form>
            <form method="POST" action="{{ route('businesses.generate', $business) }}">
                @csrf
                <button class="rounded bg-slate-900 px-4 py-2 text-white">Generate website</button>
            </form>
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            <section class="rounded bg-white p-5 shadow">
                <h3 class="font-semibold">Evidence</h3>
                <ul class="mt-3 space-y-3 text-sm">
                    @forelse($business->sources as $source)
                        <li class="rounded border border-slate-200 p-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                @if($source->url)
                                    <a class="break-all underline" href="{{ $source->url }}">{{ $source->url }}</a>
                                @else
                                    <span class="break-all font-medium">
                                        {{ $filesBySource->get($source->id)?->original_name ?? ucfirst(str_replace('_', ' ', $source->type)) }}
                                    </span>
                                @endif
                                <span class="text-slate-500">{{ ucfirst($source->status) }}</span>
                            </div>
                            @if($source->status === 'unavailable')
                                <p class="mt-2 text-slate-500">{{ $source->metadata['reason'] ?? 'This source could not be read. Check the URL or try another file.' }}</p>
                            @elseif($source->type === 'upload_image' && $source->status === 'submitted')
                                <p class="mt-2 text-slate-500">Image saved as evidence. OCR is not configured, so text is not extracted.</p>
                            @endif
                        </li>
                    @empty
                        <li class="text-slate-500">No sources yet.</li>
                    @endforelse
                </ul>
            </section>

            <section class="rounded bg-white p-5 shadow">
                <h3 class="font-semibold">Facts requiring review</h3>
                <ul class="mt-3 space-y-3 text-sm">
                    @forelse($business->facts as $fact)
                        <li>
                            {{ $fact->field }}: {{ $fact->value }} · {{ ucfirst($fact->status) }}
                            @if($conflictingFactIds->contains($fact->id))
                                <p class="mt-1 text-amber-800">Conflicting value: ask the business owner to clarify before approving.</p>
                            @endif
                            @if($fact->source?->url)
                                <p class="mt-1 break-all text-slate-500">
                                    Evidence: <a class="underline" href="{{ $fact->source->url }}">{{ $fact->source->url }}</a>
                                </p>
                            @elseif($filesBySource->has($fact->business_source_id))
                                <p class="mt-1 text-slate-500">Evidence file: {{ $filesBySource->get($fact->business_source_id)->original_name }}</p>
                            @endif
                            @if($fact->status === 'candidate')
                                <span class="ml-2 inline-flex gap-2">
                                    @unless($conflictingFactIds->contains($fact->id))
                                        <form method="POST" action="{{ route('businesses.facts.review', [$business, $fact]) }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="verified">
                                            <button class="underline">Verify</button>
                                        </form>
                                    @endunless
                                    <form method="POST" action="{{ route('businesses.facts.review', [$business, $fact]) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="rejected">
                                        <button class="underline">Reject</button>
                                    </form>
                                </span>
                            @elseif($conflictingFactIds->contains($fact->id) && $fact->status === 'verified')
                                <form method="POST" action="{{ route('businesses.facts.review', [$business, $fact]) }}" class="ml-2 inline">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="rejected">
                                    <button class="underline">Reject incorrect verified value</button>
                                </form>
                            @endif
                        </li>
                    @empty
                        <li class="text-slate-500">No extracted facts.</li>
                    @endforelse
                </ul>
            </section>
        </div>

        <section class="rounded bg-white p-5 shadow">
            <h3 class="font-semibold">Websites</h3>
            @forelse($business->sites as $site)
                <p class="mt-3">
                    <a class="underline" href="{{ route('sites.edit', $site) }}">Edit {{ $site->slug }}</a>
                    · {{ ucfirst($site->status) }}
                </p>
            @empty
                <p class="mt-2 text-sm text-slate-500">Generation creates a draft from verified facts.</p>
            @endforelse
        </section>
    </div>
</x-app-layout>
