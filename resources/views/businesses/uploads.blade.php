<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-xl font-semibold">Uploads · {{ $business->name }}</h2>
            <a class="text-sm text-slate-600 underline" href="{{ route('businesses.show', $business) }}">Business evidence</a>
        </div>
    </x-slot>
    <main class="mx-auto max-w-5xl space-y-6 p-6">
        @if(session('status'))
            <p class="rounded bg-emerald-50 p-3 text-sm text-emerald-800" role="status">{{ session('status') }}</p>
        @endif
        @if($errors->any())
            <div class="rounded bg-red-50 p-3 text-sm text-red-800" role="alert">
                <p class="font-medium">Upload could not be completed.</p>
                <ul class="mt-1 list-inside list-disc">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <section class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
            <h3 class="font-semibold text-slate-900">Add business references</h3>
            <p class="mt-1 text-sm text-slate-600">PDFs and price lists are stored privately and queued for text extraction. Images are retained as business-provided references. Each file must be 10 MB or smaller; up to 10 files can be submitted at once.</p>
            <form class="mt-5 space-y-4" method="POST" action="{{ route('businesses.uploads.store', $business) }}" enctype="multipart/form-data" data-upload-form>
                @csrf
                <label class="block text-sm font-medium text-slate-700" for="uploads">Select PDFs or images</label>
                <input id="uploads" name="uploads[]" type="file" multiple required accept=".pdf,.jpg,.jpeg,.png,.webp,application/pdf,image/jpeg,image/png,image/webp" class="block w-full rounded border border-slate-300 p-2 text-sm">
                <div data-upload-progress hidden>
                    <div class="flex justify-between text-xs text-slate-600"><span data-upload-message role="status" aria-live="polite">Preparing upload</span><span data-upload-percent>0%</span></div>
                    <progress class="mt-2 h-2 w-full" max="100" value="0" aria-label="Upload progress" data-upload-bar></progress>
                </div>
                <button type="submit" class="rounded bg-slate-900 px-4 py-2 text-sm font-medium text-white">Upload files</button>
            </form>
        </section>

        <section class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 class="font-semibold text-slate-900">Previously submitted files</h3>
                    <p class="mt-1 text-sm text-slate-600">Uploaded files are private to this business owner. Review extracted candidate facts before using them in generation.</p>
                </div>
                <a class="text-sm font-medium text-slate-800 underline" href="{{ route('businesses.show', $business) }}">Review facts</a>
            </div>
            <ul class="mt-4 divide-y divide-slate-100">
                @forelse($files as $file)
                    <li class="flex flex-wrap items-center justify-between gap-3 py-3">
                        <div class="min-w-0">
                            <p class="break-all text-sm font-medium text-slate-900">{{ $file->original_name }}</p>
                            <p class="mt-1 text-xs text-slate-500">{{ strtoupper($file->kind) }} · {{ $file->mime_type }} · {{ number_format($file->size / 1024, 1) }} KB</p>
                        </div>
                        <span class="rounded-full bg-slate-100 px-3 py-1 text-xs text-slate-700">{{ ucfirst($file->source?->status ?? 'stored') }}</span>
                    </li>
                @empty
                    <li class="py-4 text-sm text-slate-500">No files uploaded for this business yet.</li>
                @endforelse
            </ul>
        </section>
    </main>
</x-app-layout>
