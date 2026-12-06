<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="{{ $preview ? $businessName.' — private website preview; content may need factual review.' : $businessName.' — a website built from verified business details.' }}">
    @if($preview)<meta name="robots" content="noindex,nofollow">@endif
    <title>{{ $businessName }}{{ $preview ? ' · Preview' : '' }}</title>
    @vite(['resources/css/app.css'])
</head>
<body>
    @php
        $hero = $sections->firstWhere('key', 'hero');
        $heroCta = data_get($hero?->content, 'cta');
        $ctaLabels = config('website-themes.cta_labels', []);
        $about = $sections->firstWhere('key', 'about');
        $products = $sections->firstWhere('key', 'products');
        $heroTargetSection = $sections->first(fn ($section) => $section->key !== 'hero');
        $heroTarget = $products
            ? '#section-products'
            : ($about ? '#about' : ($heroTargetSection ? '#section-'.\Illuminate\Support\Str::slug($heroTargetSection->key) : '#site-footer'));
        $navigationSections = $sections->filter(fn ($section) => ! in_array($section->key, ['hero', 'contact'], true));
        $showcaseEyebrow = match ($theme) {
            'coffee_shop' => 'Coffee from Indian estates',
            'bakery' => 'Cakes · brownies · pastries',
            default => null,
        };
        $navigationLabels = [
            'coffee_shop' => ['products' => 'Coffee & menu', 'highlights' => 'Our story'],
            'bakery' => ['products' => 'Menu', 'highlights' => 'Our story'],
        ][$theme] ?? [];
    @endphp

    <div class="business-site business-site--{{ $theme }}">
        @if($preview)
            <aside class="border-b border-blue-200 bg-blue-50 px-4 py-3 text-center text-sm text-blue-900" role="status">
                Private preview · {{ ucfirst($site->status) }}
                <a class="ml-2 font-semibold underline" href="{{ route('sites.edit', $site) }}">Return to editor</a>
            </aside>
        @endif
        <header class="site-header">
            <a class="site-brand" href="#top" aria-label="{{ $businessName }} home">
                <span class="site-brand__mark" aria-hidden="true">{{ mb_substr($businessName, 0, 1) }}</span>
                <span class="site-brand__name">{{ $businessName }}</span>
            </a>

            <nav class="site-nav-desktop" aria-label="Main navigation">
                @if($about)
                    <a href="#about">About</a>
                @endif
                @foreach($navigationSections as $section)
                    @if($section->key !== 'about')
                        <a href="#section-{{ \Illuminate\Support\Str::slug($section->key) }}">{{ $navigationLabels[$section->key] ?? data_get($section->content, 'title', \Illuminate\Support\Str::headline($section->key)) }}</a>
                    @endif
                @endforeach
                @if($uploadedImages->isNotEmpty())
                    <a href="#gallery">Gallery</a>
                @endif
                @if($verifiedContactFacts->isNotEmpty())
                    <a href="#contact">Contact</a>
                @endif
            </nav>

            <details class="site-mobile-nav">
                <summary aria-label="Open navigation menu">Menu</summary>
                <nav class="site-mobile-nav__links" aria-label="Mobile navigation">
                    @if($about)
                        <a href="#about">About</a>
                    @endif
                    @foreach($navigationSections as $section)
                        @if($section->key !== 'about')
                            <a href="#section-{{ \Illuminate\Support\Str::slug($section->key) }}">{{ $navigationLabels[$section->key] ?? data_get($section->content, 'title', \Illuminate\Support\Str::headline($section->key)) }}</a>
                        @endif
                    @endforeach
                    @if($uploadedImages->isNotEmpty())
                        <a href="#gallery">Gallery</a>
                    @endif
                    @if($verifiedContactFacts->isNotEmpty())
                        <a href="#contact">Contact</a>
                    @endif
                </nav>
            </details>
        </header>

        <main id="top">
            <section class="site-hero site-wrap" aria-labelledby="hero-title">
                <div class="site-hero__copy">
                    <p class="site-eyebrow"><span aria-hidden="true"></span> {{ $showcaseEyebrow ?? 'Evidence-led business website' }}</p>
                    <h1 id="hero-title">{{ data_get($hero?->content, 'title', $businessName) }}</h1>
                    @if(filled(data_get($hero?->content, 'body')))
                        <p class="site-hero__description">{{ data_get($hero->content, 'body') }}</p>
                    @else
                        <p class="site-hero__description">A clear introduction built from the business details available.</p>
                    @endif
                    @if(in_array($heroCta, $ctaLabels, true))
                        <a class="site-button" href="{{ $heroTarget }}">{{ $heroCta }} <span aria-hidden="true">→</span></a>
                    @elseif($verifiedWebsite)
                        <a class="site-button" href="{{ $verifiedWebsite }}" target="_blank" rel="noopener noreferrer">Visit website <span aria-hidden="true">↗</span></a>
                    @endif
                    <p class="site-hero__note">{{ $preview ? 'Private preview may include content awaiting factual review; verify it before publishing.' : 'Only reviewed details are presented as business information.' }}</p>
                </div>
                <div class="site-hero__art" aria-hidden="true">
                    @include('sites.partials.theme-art')
                </div>
            </section>

            <div class="site-trust-bar" aria-label="Website principles">
                @if($preview)
                    <span>Private preview</span>
                    <span>May include unreviewed content</span>
                    <span>Not public until reviewed and published</span>
                @else
                    <span>Built around verified details</span>
                    <span>Source-aware content</span>
                    <span>Designed for every screen</span>
                @endif
            </div>

            <div class="site-wrap site-content">
                @foreach($sections as $section)
                    @if(! in_array($section->key, ['hero', 'contact', 'gallery'], true))
                        <section
                            id="{{ $section->key === 'about' ? 'about' : 'section-'.\Illuminate\Support\Str::slug($section->key) }}"
                            class="site-section {{ in_array($section->key, ['products', 'services', 'menu', 'highlights'], true) ? 'site-section--feature' : '' }}"
                            aria-labelledby="section-title-{{ $section->id }}"
                        >
                            <div class="site-section__heading">
                                <p class="site-eyebrow site-eyebrow--small">{{ $section->key === 'about' ? 'Our story' : ($section->key === 'highlights' ? 'Craft & quality' : 'More information') }}</p>
                                <h2 id="section-title-{{ $section->id }}">{{ data_get($section->content, 'title') }}</h2>
                            </div>
                            @if(filled(data_get($section->content, 'body')))
                                <div class="site-section__body">{{ data_get($section->content, 'body') }}</div>
                            @endif
                            @if(! empty($sectionSources[$section->id] ?? []))
                                <p class="site-citation">
                                    Sources:
                                    @foreach($sectionSources[$section->id] as $source)
                                        <a href="{{ $source['url'] }}" target="_blank" rel="noopener noreferrer">{{ $source['label'] }}</a>@if(! $loop->last), @endif
                                    @endforeach
                                </p>
                            @endif
                        </section>
                    @endif
                @endforeach

                @if($uploadedImages->isNotEmpty())
                    <section id="gallery" class="site-section" aria-labelledby="gallery-title">
                        <div class="site-section__heading">
                            <p class="site-eyebrow site-eyebrow--small">Business-provided imagery</p>
                            <h2 id="gallery-title">Gallery</h2>
                        </div>
                        <div class="site-gallery">
                            @foreach($uploadedImages as $image)
                                <figure class="site-gallery__item">
                                    <img src="{{ $image['url'] }}" alt="{{ $image['alt'] }}" loading="lazy">
                                    <figcaption>{{ $image['attribution'] }}</figcaption>
                                </figure>
                            @endforeach
                        </div>
                    </section>
                @endif

                @if($verifiedContactFacts->isNotEmpty())
                    <section id="contact" class="site-section site-contact" aria-labelledby="contact-title">
                        <div class="site-section__heading">
                            <p class="site-eyebrow site-eyebrow--small">Verified details</p>
                            <h2 id="contact-title">Contact</h2>
                        </div>
                        <ul class="site-contact__list">
                            @foreach($verifiedContactFacts as $fact)
                                <li>
                                    <span>{{ \Illuminate\Support\Str::headline($fact->field) }}</span>
                                    @if($fact->field === 'email')
                                        <a href="mailto:{{ $fact->value }}">{{ $fact->value }}</a>
                                    @elseif($fact->field === 'phone')
                                        <a href="tel:{{ preg_replace('/[^+0-9]/', '', $fact->value) }}">{{ $fact->value }}</a>
                                    @else
                                        <strong>{{ $fact->value }}</strong>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif
            </div>
        </main>

        <footer id="site-footer" class="site-footer">
            <div class="site-wrap site-footer__inner">
                <div>
                    <a class="site-brand site-brand--footer" href="#top">
                        <span class="site-brand__mark" aria-hidden="true">{{ mb_substr($businessName, 0, 1) }}</span>
                        <span class="site-brand__name">{{ $businessName }}</span>
                    </a>
                    <p class="site-footer__note">Business information is limited to reviewed evidence.</p>
                </div>
                @if($verifiedSources->isNotEmpty())
                    <div class="site-footer__sources">
                        <h2>Evidence sources</h2>
                        <ul>
                            @foreach($verifiedSources as $source)
                                <li><a href="{{ $source['url'] }}" target="_blank" rel="noopener noreferrer">{{ $source['label'] }}</a></li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
        </footer>
    </div>
</body>
</html>
