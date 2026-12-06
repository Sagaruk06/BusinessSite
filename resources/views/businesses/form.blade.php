<x-app-layout>
    <x-slot name="header"><h2 class="text-xl font-semibold">{{ $business->exists ? 'Edit business' : 'New business' }}</h2></x-slot>
    <form method="POST" enctype="multipart/form-data" action="{{ $business->exists ? route('businesses.update', $business) : route('businesses.store') }}" class="mx-auto max-w-3xl space-y-5 p-6">
        @csrf @if($business->exists) @method('PUT') @endif
        <div class="space-y-4 rounded-lg bg-white p-6 shadow">
            <label class="block">Business name<input class="mt-1 w-full rounded border-slate-300" name="name" value="{{ old('name', $business->name) }}" required></label>
            <label class="block">City<input class="mt-1 w-full rounded border-slate-300" name="city" value="{{ old('city', $business->city) }}"></label>
            <label class="block">Official website<input class="mt-1 w-full rounded border-slate-300" name="website_url" value="{{ old('website_url', $business->website_url) }}"></label>
            <label class="block">Google Business listing<input class="mt-1 w-full rounded border-slate-300" name="google_business_url" value="{{ old('google_business_url', $business->google_business_url) }}"></label>
            <div class="grid gap-4 sm:grid-cols-2"><label>Phone<input class="mt-1 w-full rounded border-slate-300" name="phone" value="{{ old('phone', $business->phone) }}"></label><label>Email<input class="mt-1 w-full rounded border-slate-300" name="email" value="{{ old('email', $business->email) }}"></label></div>
            <div class="grid gap-4 sm:grid-cols-3"><label>Instagram<input class="mt-1 w-full rounded border-slate-300" name="social_links[instagram]" value="{{ old('social_links.instagram', data_get($business->social_links, 'instagram')) }}"></label><label>Facebook<input class="mt-1 w-full rounded border-slate-300" name="social_links[facebook]" value="{{ old('social_links.facebook', data_get($business->social_links, 'facebook')) }}"></label><label>LinkedIn<input class="mt-1 w-full rounded border-slate-300" name="social_links[linkedin]" value="{{ old('social_links.linkedin', data_get($business->social_links, 'linkedin')) }}"></label></div>
            <label class="block">Files (PDF, price lists, photos)<input class="mt-1 block w-full" type="file" name="uploads[]" multiple accept=".pdf,image/jpeg,image/png,image/webp"></label>
        </div>
        <button class="rounded bg-slate-900 px-4 py-2 text-white">Save business</button>
        @if($errors->any())<p class="text-red-700">{{ $errors->first() }}</p>@endif
    </form>
</x-app-layout>
