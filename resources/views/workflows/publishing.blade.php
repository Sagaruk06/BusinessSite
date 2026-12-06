<x-app-layout>
    <x-slot name="header"><h2 class="text-xl font-semibold">Drafts and publishing</h2></x-slot>
    <main class="mx-auto max-w-6xl space-y-5 p-6">
        <p class="text-sm text-slate-600">Preview drafts privately, publish when ready, and unpublish a live site without deleting its content.</p>
        @if(session('status'))
            <p class="rounded bg-emerald-50 p-3 text-sm text-emerald-800" role="status">{{ session('status') }}</p>
        @endif
        @if($sites->isEmpty())
            <section class="rounded-lg border border-slate-200 bg-white p-8 text-center shadow-sm">
                <h3 class="font-semibold">No website drafts yet</h3>
                <p class="mt-2 text-sm text-slate-600">Generate a website from verified business facts to manage its draft and publishing state here.</p>
                <a class="mt-4 inline-flex text-sm font-medium underline" href="{{ route('workflows.generation') }}">Open website generation</a>
            </section>
        @else
            <ul class="space-y-4">
                @foreach($sites as $site)
                    <li class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="flex flex-wrap items-start justify-between gap-4">
                            <div class="min-w-0">
                                <h3 class="font-semibold">{{ $site->business->name }}</h3>
                                <p class="mt-1 text-sm text-slate-600">Status: {{ ucfirst($site->status) }} · {{ $site->slug }}</p>
                                @if($site->status === 'published')
                                    <a class="mt-2 block break-all text-sm underline" href="{{ route('sites.public', $site) }}" target="_blank" rel="noopener noreferrer">{{ route('sites.public', $site) }}</a>
                                @else
                                    <p class="mt-2 text-sm text-slate-500">Private draft · not publicly available</p>
                                @endif
                            </div>
                            <div class="flex flex-wrap gap-2">
                                <a class="rounded border border-slate-300 px-3 py-2 text-sm font-medium hover:bg-slate-50" href="{{ route('sites.preview', $site) }}">Preview</a>
                                <a class="rounded border border-slate-300 px-3 py-2 text-sm font-medium hover:bg-slate-50" href="{{ route('sites.edit', $site) }}">Edit</a>
                                @if($site->status === 'published')
                                    <form method="POST" action="{{ route('sites.unpublish', $site) }}" onsubmit="return confirm('Unpublish this website? Its content will remain as a draft.');">
                                        @csrf @method('DELETE')
                                        <button class="rounded border border-amber-300 px-3 py-2 text-sm font-medium text-amber-900 hover:bg-amber-50">Unpublish</button>
                                    </form>
                                @else
                                    <form method="POST" action="{{ route('sites.publish', $site) }}">
                                        @csrf
                                        <button class="rounded bg-slate-900 px-3 py-2 text-sm font-medium text-white">Publish</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </li>
                @endforeach
            </ul>
            {{ $sites->links() }}
        @endif
    </main>
</x-app-layout>
