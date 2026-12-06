<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Dashboard') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <div class="flex items-center justify-between"><div><p class="font-semibold">Your workspace</p><p class="mt-1 text-sm text-gray-600">Collect evidence, review facts, then create a publishable website.</p></div><a class="rounded bg-slate-900 px-4 py-2 text-white" href="{{ route('businesses.index') }}">Manage businesses</a></div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
