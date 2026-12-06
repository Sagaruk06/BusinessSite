<x-app-layout>
    <x-slot name="header"><h2 class="text-xl font-semibold">Website editor: {{ $site->business->name }}</h2></x-slot>
    <div class="mx-auto max-w-4xl space-y-5 p-6">
        @if(session('status'))<p class="rounded bg-emerald-50 p-3 text-emerald-800">{{ session('status') }}</p>@endif
        @if($errors->any())<div class="rounded bg-amber-50 p-3 text-amber-900" role="alert">{{ $errors->first() }}</div>@endif
        <div class="flex flex-wrap gap-4">
            <a class="text-sm underline" href="{{ route('sites.preview', $site) }}">Private preview</a>
            <a class="text-sm underline" href="{{ route('workflows.editing') }}">All websites</a>
        </div>
        @foreach($site->sections->sortBy('position') as $section)
            <section class="rounded bg-white p-5 shadow">
                @if(data_get($section->content, 'fact_reviewed', true) !== true)
                    <p class="mb-3 rounded bg-amber-50 p-3 text-sm text-amber-900" role="alert">
                        This generated or edited section is private until you verify its cited facts. Ask the business owner about any uncertain claim before approving it.
                    </p>
                    <form method="POST" action="{{ route('sites.sections.review', [$site, $section]) }}" class="mb-3">
                        @csrf @method('PATCH')
                        <label class="mb-2 flex items-start gap-2 text-sm text-slate-700">
                            <input type="checkbox" name="confirm_verified" value="1" required class="mt-1 rounded border-slate-300">
                            I checked every factual claim in this section against its cited verified evidence and confirmed uncertain details with the business owner.
                        </label>
                        <button class="rounded border border-amber-800 px-3 py-1 text-sm font-medium">Approve reviewed section</button>
                    </form>
                @endif
                <form method="POST" action="{{ route('sites.sections.update', [$site, $section]) }}" class="space-y-3">@csrf @method('PATCH')
                    <p class="text-sm text-slate-500">{{ $section->key }}</p>
                    <label class="block text-sm font-medium text-slate-700">Title
                        <input class="mt-1 w-full rounded border-slate-300" name="title" value="{{ data_get($section->content, 'title') }}">
                    </label>
                    <label class="block text-sm font-medium text-slate-700">Body
                        <textarea class="mt-1 w-full rounded border-slate-300" name="body" rows="4">{{ data_get($section->content, 'body') }}</textarea>
                    </label>
                    <label class="block text-sm font-medium text-slate-700">Call to action
                        <input class="mt-1 w-full rounded border-slate-300" name="cta" value="{{ data_get($section->content, 'cta') }}">
                    </label>
                    <button class="rounded border px-3 py-1">Save section</button>
                </form>
                <form method="POST" action="{{ route('sites.sections.regenerate', [$site, $section]) }}" class="mt-3">@csrf<button class="text-sm underline">Regenerate this section</button></form>
            </section>
        @endforeach
        @if($site->status === 'published')
            <a class="underline" href="{{ route('sites.public', $site) }}">View public site</a>
            <form method="POST" action="{{ route('sites.unpublish', $site) }}">@csrf @method('DELETE')<button>Unpublish</button></form>
        @else
            <form method="POST" action="{{ route('sites.publish', $site) }}">@csrf<button class="rounded bg-slate-900 px-4 py-2 text-white">Publish</button></form>
        @endif
    </div>
</x-app-layout>
