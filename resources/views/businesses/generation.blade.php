<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-xl font-semibold">AI website generation · {{ $business->name }}</h2>
            <a class="text-sm text-slate-600 underline" href="{{ route('businesses.show', $business) }}">Review business facts</a>
        </div>
    </x-slot>
    @php
        $verifiedCount = $business->facts->where('status', 'verified')->count();
        $candidateCount = $business->facts->where('status', 'candidate')->count();
        $publishedSite = $business->sites->firstWhere('status', 'published');
    @endphp
    <main class="mx-auto max-w-5xl space-y-6 p-6">
        @if(session('status'))
            <p class="rounded bg-emerald-50 p-3 text-sm text-emerald-800" role="status">{{ session('status') }}</p>
        @endif
        @if($errors->has('generation'))
            <p class="rounded bg-amber-50 p-3 text-sm text-amber-900" role="alert">{{ $errors->first('generation') }}</p>
        @endif
        <section class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
            <h3 class="font-semibold text-slate-900">Generate from reviewed evidence</h3>
            <p class="mt-2 text-sm text-slate-600">Only approved facts are sent for website generation. Candidate facts and unverified claims are excluded. Uploaded images can be used as business-provided gallery references; scanned PDFs need OCR, which is not configured.</p>
            <dl class="mt-5 grid gap-3 sm:grid-cols-3">
                <div class="rounded bg-slate-50 p-3"><dt class="text-xs text-slate-500">Verified facts</dt><dd class="mt-1 font-semibold">{{ $verifiedCount }}</dd></div>
                <div class="rounded bg-slate-50 p-3"><dt class="text-xs text-slate-500">Unreviewed candidates</dt><dd class="mt-1 font-semibold">{{ $candidateCount }}</dd></div>
                <div class="rounded bg-slate-50 p-3"><dt class="text-xs text-slate-500">Uploaded references</dt><dd class="mt-1 font-semibold">{{ $business->files->count() }}</dd></div>
            </dl>

            @unless($geminiConfigured)
                <p class="mt-5 rounded bg-amber-50 p-3 text-sm text-amber-900">AI generation is unavailable because Gemini is not configured. No generation request will be queued and existing website content will remain unchanged.</p>
            @endunless
            @if($publishedSite)
                <p class="mt-5 rounded bg-blue-50 p-3 text-sm text-blue-900">A published website already exists. This workflow will not overwrite it; edit its sections to make changes.</p>
                <a class="mt-4 inline-flex text-sm font-medium underline" href="{{ route('sites.edit', $publishedSite) }}">Open the published website editor</a>
            @elseif($site?->generation_metadata)
                <p class="mt-5 text-sm text-slate-700">Latest generation status: <strong>{{ ucfirst(data_get($site->generation_metadata, 'status', 'unknown')) }}</strong>
                    @if(data_get($site->generation_metadata, 'message')) · {{ data_get($site->generation_metadata, 'message') }} @endif
                </p>
            @endif
            <form class="mt-5" method="POST" action="{{ route('businesses.generate', $business) }}">
                @csrf
                <button @disabled(! $geminiConfigured || $verifiedCount === 0 || $publishedSite) class="rounded bg-slate-900 px-4 py-2 text-sm font-medium text-white disabled:cursor-not-allowed disabled:opacity-50">Generate website draft</button>
                @if($verifiedCount === 0)
                    <p class="mt-2 text-sm text-slate-500">Approve at least one candidate fact before generating.</p>
                @endif
            </form>
        </section>
        @if($site && ! $publishedSite)
            <a class="text-sm font-medium underline" href="{{ route('sites.edit', $site) }}">Open existing draft editor</a>
        @endif
    </main>
</x-app-layout>
