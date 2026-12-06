<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'BusinessSite') }} — Build your business online</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="auth-page">
        @if (request()->routeIs('login', 'register'))
            <main class="auth-standalone">
                <a class="auth-login-card-emblem" href="{{ url('/') }}" aria-label="{{ config('app.name', 'BusinessSite') }} home">
                    <span><x-application-logo aria-hidden="true" /></span>
                </a>
                {{ $slot }}
            </main>
        @else
            <div class="auth-legacy-wrap">
                <a class="auth-brand" href="{{ url('/') }}" aria-label="{{ config('app.name', 'BusinessSite') }} home">
                    <span class="auth-brand__mark">
                        <x-application-logo aria-hidden="true" />
                    </span>
                    <span class="auth-brand__copy">
                        <span class="auth-brand__name">{{ config('app.name', 'BusinessSite') }}</span>
                        <span class="auth-brand__tagline">Your business, beautifully online.</span>
                    </span>
                </a>
                <div class="auth-legacy-panel">
                    {{ $slot }}
                </div>
            </div>
        @endif
    </body>
</html>
