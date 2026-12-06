<x-app-layout>
    <x-slot name="header"><h2 class="text-xl font-semibold">Website editor: {{ $site->business->name }}</h2></x-slot>
    <div class="mx-auto max-w-4xl space-y-5 p-6">
        @if(session('status'))<p class="rounded bg-emerald-50 p-3 text-emerald-800">{{ session('status') }}</p>@endif
        @foreach($site->sections->sortBy('position') as $section)
            <section class="rounded bg-white p-5 shadow">
                <form method="POST" action="{{ route('sites.sections.update', [$site, $section]) }}" class="space-y-3">@csrf @method('PATCH')
                    <p class="text-sm text-slate-500">{{ $section->key }}</p>
                    <input class="w-full rounded border-slate-300" name="title" value="{{ data_get($section->content, 'title') }}">
                    <textarea class="w-full rounded border-slate-300" name="body" rows="4">{{ data_get($section->content, 'body') }}</textarea>
                    <input class="w-full rounded border-slate-300" name="cta" value="{{ data_get($section->content, 'cta') }}">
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
