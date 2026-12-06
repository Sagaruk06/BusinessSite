<x-app-layout>
    <x-slot name="header"><h2 class="text-xl font-semibold">Section editing</h2></x-slot>
    <main class="mx-auto max-w-6xl space-y-5 p-6">
        <p class="text-sm text-slate-600">Choose one of your generated websites to edit and regenerate individual sections. Saving a section preserves the others.</p>
        @if($sites->isEmpty())
            <section class="rounded-lg border border-slate-200 bg-white p-8 text-center shadow-sm">
                <h3 class="font-semibold">No generated websites yet</h3>
                <p class="mt-2 text-sm text-slate-600">Review business facts before generating a first draft.</p>
                <a class="mt-4 inline-flex text-sm font-medium underline" href="{{ route('workflows.generation') }}">Open website generation</a>
            </section>
        @else
            <ul class="grid gap-4 md:grid-cols-2">
                @foreach($sites as $site)
                    <li class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
                        <h3 class="font-semibold">{{ $site->business->name }}</h3>
                        <p class="mt-1 text-sm text-slate-600">{{ $site->slug }} · {{ ucfirst($site->status) }}</p>
                        <p class="mt-1 text-xs text-slate-500">{{ $site->sections_count }} editable section{{ $site->sections_count === 1 ? '' : 's' }}</p>
                        <a class="mt-4 inline-flex rounded border border-slate-300 px-3 py-2 text-sm font-medium hover:bg-slate-50" href="{{ route('sites.edit', $site) }}">Open editor</a>
                    </li>
                @endforeach
            </ul>
            {{ $sites->links() }}
        @endif
    </main>
</x-app-layout>
