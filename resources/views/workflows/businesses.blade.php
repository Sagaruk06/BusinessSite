<x-app-layout>
    <x-slot name="header"><h2 class="text-xl font-semibold">{{ $title }}</h2></x-slot>
    <main class="mx-auto max-w-6xl space-y-6 p-6">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <p class="max-w-3xl text-sm text-slate-600">{{ $description }}</p>
            <a class="rounded bg-slate-900 px-4 py-2 text-sm font-medium text-white" href="{{ route('businesses.create') }}">Add a business</a>
        </div>

        @if($businesses->isEmpty())
            <section class="rounded-lg border border-slate-200 bg-white p-8 text-center shadow-sm">
                <h3 class="font-semibold text-slate-900">Start with a business profile</h3>
                <p class="mt-2 text-sm text-slate-600">Create a business first. This workflow will then be linked to its records and evidence.</p>
                <a class="mt-5 inline-flex rounded bg-slate-900 px-4 py-2 text-sm font-medium text-white" href="{{ route('businesses.create') }}">Create business</a>
            </section>
        @else
            <ul class="grid gap-4 md:grid-cols-2">
                @foreach($businesses as $business)
                    <li class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="flex flex-wrap items-start justify-between gap-4">
                            <div>
                                <h3 class="font-semibold text-slate-900">{{ $business->name }}</h3>
                                <p class="mt-1 text-sm text-slate-600">{{ $business->city ?: 'Location not set' }}</p>
                                <p class="mt-3 text-xs text-slate-500">{{ $business->facts_count }} saved facts · {{ $business->sites_count }} website{{ $business->sites_count === 1 ? '' : 's' }}</p>
                            </div>
                            <a class="shrink-0 rounded border border-slate-300 px-3 py-2 text-sm font-medium text-slate-800 hover:bg-slate-50" href="{{ route($actionRoute, $business) }}">Open workflow</a>
                        </div>
                    </li>
                @endforeach
            </ul>
            {{ $businesses->links() }}
        @endif
    </main>
</x-app-layout>
