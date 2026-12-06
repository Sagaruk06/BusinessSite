<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="business-home-document">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#080a14">
    <title>{{ config('app.name', 'BusinessSite') }} — Your Business. Your Website.</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="business-home">
    <div class="business-home__ambient" aria-hidden="true">
        <span class="business-home__ambient-glow business-home__ambient-glow--blue"></span>
        <span class="business-home__ambient-glow business-home__ambient-glow--violet"></span>
        <span class="business-home__ambient-grid"></span>
    </div>

    <header class="home-header">
        <a class="home-brand" href="{{ url('/') }}" aria-label="{{ config('app.name', 'BusinessSite') }} home">
            <span class="home-brand__logo">
                <x-application-logo aria-hidden="true" />
            </span>
            <span class="home-brand__name">{{ config('app.name', 'BusinessSite') }}</span>
        </a>

        <nav class="home-nav" aria-label="Main navigation">
            <a class="home-nav__active" href="{{ url('/') }}">Home</a>
            <a href="#templates">Templates</a>
            <a href="#features">Features</a>
            <a href="#how-it-works">How It Works</a>
            <span aria-disabled="true" title="Pricing information is not available yet">Pricing</span>
            <span aria-disabled="true" title="No contact page is available yet">Contact</span>
        </nav>

        <div class="home-header__actions">
            <a class="home-button home-button--quiet" href="{{ route('login') }}">Sign In</a>
            <a class="home-button home-button--primary" href="{{ route('register') }}">Create Account <span aria-hidden="true">↗</span></a>
        </div>
    </header>

    <main>
        <section class="home-hero home-hero--cinematic" aria-labelledby="home-hero-title">
            <div class="home-hero__environment" aria-hidden="true">
                <span class="home-hero__environment-scene home-hero__environment-scene--restaurant"></span>
                <span class="home-hero__environment-scene home-hero__environment-scene--bakery"></span>
                <span class="home-hero__environment-scene home-hero__environment-scene--coffee"></span>
                <span class="home-hero__environment-scene home-hero__environment-scene--property"></span>
                <span class="home-hero__environment-scene home-hero__environment-scene--clinic"></span>
                <span class="home-hero__environment-scene home-hero__environment-scene--portfolio"></span>
                <span class="home-hero__environment-floor"></span>
            </div>

            <div class="home-hero__visual">
                <div class="home-scene-orbit home-scene-orbit--one" aria-hidden="true"></div>
                <div class="home-scene-orbit home-scene-orbit--two" aria-hidden="true"></div>
                <div class="home-scene__frame" data-home-scene data-scene-fallback="false" aria-label="A designer builds a website at a laptop as business website previews move through softly changing studio scenes">
                    <canvas class="home-scene__canvas" aria-hidden="true"></canvas>
                    <div class="home-scene__fallback" aria-hidden="true">
                        <div class="home-scene__developer">
                            <span class="home-scene__developer-hair"></span>
                            <span class="home-scene__developer-head"></span>
                            <span class="home-scene__developer-body"></span>
                            <span class="home-scene__developer-arm home-scene__developer-arm--left"></span>
                            <span class="home-scene__developer-arm home-scene__developer-arm--right"></span>
                            <span class="home-scene__laptop"><i></i></span>
                        </div>
                        <span class="home-scene__preview home-scene__preview--one">Restaurant</span>
                        <span class="home-scene__preview home-scene__preview--two">Bakery</span>
                        <span class="home-scene__preview home-scene__preview--three">Coffee Shop</span>
                        <span class="home-scene__preview home-scene__preview--four">Real Estate</span>
                        <span class="home-scene__preview home-scene__preview--five">Healthcare</span>
                        <span class="home-scene__preview home-scene__preview--six">Portfolio</span>
                    </div>
                </div>
                <div class="home-hero__visual-caption">
                    <span class="home-hero__live-dot"></span>
                    <span>From first idea to live website</span>
                </div>
            </div>

            <div class="home-hero__shade" aria-hidden="true"></div>

            <div class="home-hero__copy">
                <p class="home-eyebrow"><span></span> Your next chapter starts here</p>
                <h1 id="home-hero-title">Your Business.<br><span>Your Website.</span></h1>
                <p class="home-hero__description">
                    Bring your business online with a website shaped around your story. Gather your details, review what matters, then make it yours.
                </p>
                <div class="home-hero__actions">
                    <a class="home-button home-button--primary home-button--large" href="{{ route('register') }}">Create Account <span aria-hidden="true">↗</span></a>
                    <a class="home-button home-button--outline home-button--large" href="{{ route('login') }}">Sign In <span aria-hidden="true">→</span></a>
                </div>
                <div class="home-hero__assurance">
                    <span class="home-hero__assurance-mark" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><path d="M12 3 19 6v5c0 4.7-3 8-7 10-4-2-7-5.3-7-10V6l7-3Z"/><path d="m9 12 2 2 4-4"/></svg>
                    </span>
                    <span>Review every detail. Publish when you’re ready.</span>
                </div>
            </div>

            <div class="home-hero__previews">
                @include('partials.template-carousel', [
                    'templateCategories' => [
                        ['title' => 'Restaurant', 'style' => 'restaurant'],
                        ['title' => 'Bakery', 'style' => 'bakery'],
                        ['title' => 'Coffee Shop', 'style' => 'coffee'],
                        ['title' => 'Real Estate', 'style' => 'property'],
                        ['title' => 'Healthcare', 'style' => 'health'],
                        ['title' => 'Portfolio', 'style' => 'portfolio'],
                    ],
                ])
            </div>
        </section>

        @include('partials.home-template-gallery', ['templates' => $templates])

        <section class="home-about" id="about" aria-labelledby="home-about-title">
            <div>
                <p class="home-eyebrow"><span></span> About BusinessSite</p>
                <h2 id="home-about-title">Build from what you can verify. Keep control of what goes live.</h2>
            </div>
            <p>BusinessSite brings your business details, source research and website editing into one workflow. Review extracted information before it is used, shape the draft, and choose when to publish.</p>
        </section>

        <section class="home-process" id="how-it-works" aria-labelledby="home-process-title">
            <div class="home-process__intro">
                <p class="home-eyebrow"><span></span> A clear path forward</p>
                <h2 id="home-process-title">From business details to published website.</h2>
                <p>A guided workflow keeps research, review, generation and publishing in your hands.</p>
            </div>
            <ol class="home-process__steps">
                <li><span>01</span><strong>Add Business Details</strong><small>Enter your business information, links and supporting files.</small></li>
                <li><span>02</span><strong>Review Information</strong><small>Check sources and approve or reject candidate facts yourself.</small></li>
                <li><span>03</span><strong>Generate Website</strong><small>Create a draft using verified facts and the chosen visual category.</small></li>
                <li><span>04</span><strong>Publish</strong><small>Edit sections, keep the site as a draft or publish when ready.</small></li>
            </ol>
        </section>

        <section class="home-feature-section" id="features" aria-labelledby="home-feature-title">
            <div class="home-section-heading">
                <p class="home-eyebrow"><span></span> Tools for the full workflow</p>
                <h2 id="home-feature-title">Everything you need to shape your business website.</h2>
            </div>
            <div class="home-feature-grid home-feature-grid--five">
                <a class="home-feature-card" href="{{ route('workflows.uploads') }}" aria-label="Open PDF and image uploads workflow">
                    <span class="home-feature-card__number">01</span>
                    <h3>PDF and image uploads</h3>
                    <p>Add supporting documents and business-provided images. PDF text can be extracted; images are retained as evidence.</p>
                    <span class="home-feature-card__action">Open workflow <span aria-hidden="true">→</span></span>
                </a>
                <a class="home-feature-card" href="{{ route('workflows.research') }}" aria-label="Open website research workflow">
                    <span class="home-feature-card__number">02</span>
                    <h3>Website research</h3>
                    <p>Submit official URLs and review extracted information alongside its source and evidence.</p>
                    <span class="home-feature-card__action">Open workflow <span aria-hidden="true">→</span></span>
                </a>
                <a class="home-feature-card" href="{{ route('workflows.generation') }}" aria-label="Open AI website generation workflow">
                    <span class="home-feature-card__number">03</span>
                    <h3>AI website generation</h3>
                    <p>Generate a category-aware draft from verified facts rather than filling gaps with assumptions.</p>
                    <span class="home-feature-card__action">Open workflow <span aria-hidden="true">→</span></span>
                </a>
                <a class="home-feature-card" href="{{ route('workflows.editing') }}" aria-label="Open section editing workflow">
                    <span class="home-feature-card__number">04</span>
                    <h3>Section editing</h3>
                    <p>Update or regenerate individual sections and review your changes before publishing.</p>
                    <span class="home-feature-card__action">Open workflow <span aria-hidden="true">→</span></span>
                </a>
                <a class="home-feature-card" href="{{ route('workflows.publishing') }}" aria-label="Open drafts and publishing workflow">
                    <span class="home-feature-card__number">05</span>
                    <h3>Drafts and publishing</h3>
                    <p>Keep a private draft, publish when ready, and unpublish later if you need to revise.</p>
                    <span class="home-feature-card__action">Open workflow <span aria-hidden="true">→</span></span>
                </a>
            </div>
        </section>

        <section class="home-creation-cta" aria-labelledby="home-creation-title">
            <div>
                <p class="home-eyebrow"><span></span> Your next step</p>
                <h2 id="home-creation-title">Create your website when you’re ready.</h2>
                <p>Start with your business details, review the evidence and build a draft you control.</p>
            </div>
            <a class="home-button home-button--primary home-button--large" href="{{ auth()->check() ? route('businesses.create') : route('register') }}">Create Your Website <span aria-hidden="true">↗</span></a>
        </section>

        <section class="home-inspiration" aria-labelledby="home-inspiration-title">
            <div class="home-section-heading">
                <p class="home-eyebrow"><span></span> Ideas to explore</p>
                <h2 id="home-inspiration-title">Find a visual direction that feels like you.</h2>
            </div>
            <div class="home-inspiration-grid">
                <article class="home-inspiration-card home-inspiration-card--warm">
                    <span class="home-inspiration-card__label">Warm &amp; editorial</span>
                    <h3>Food and hospitality</h3>
                    <p>Try rich tones, considered typography and product-led layouts for restaurant, coffee shop and bakery concepts.</p>
                    <a href="#templates">Explore food templates <span aria-hidden="true">→</span></a>
                </article>
                <article class="home-inspiration-card home-inspiration-card--calm">
                    <span class="home-inspiration-card__label">Calm &amp; clear</span>
                    <h3>Property and wellness</h3>
                    <p>Use generous spacing, accessible contrast and clear information hierarchy for property and healthcare directions.</p>
                    <a href="#templates">Explore these templates <span aria-hidden="true">→</span></a>
                </article>
                <article class="home-inspiration-card home-inspiration-card--bold">
                    <span class="home-inspiration-card__label">Bold &amp; expressive</span>
                    <h3>Creative and learning</h3>
                    <p>Explore expressive image blocks, modular project grids and structured content for portfolio, education and agency concepts.</p>
                    <a href="#templates">Browse all templates <span aria-hidden="true">→</span></a>
                </article>
            </div>
        </section>

        <section class="home-contact" id="contact" aria-labelledby="home-contact-title">
            <div>
                <p class="home-eyebrow"><span></span> Contact</p>
                <h2 id="home-contact-title">Manage your website through your BusinessSite account.</h2>
                <p>A direct contact channel is not configured for this workspace. Sign in to manage an existing site or create an account to begin.</p>
            </div>
            <div class="home-contact__actions">
                <a class="home-button home-button--outline" href="{{ route('login') }}">Sign In</a>
                <a class="home-button home-button--primary" href="{{ route('register') }}">Create Account <span aria-hidden="true">↗</span></a>
            </div>
        </section>
    </main>

    <footer class="home-footer">
        <a class="home-brand" href="{{ url('/') }}" aria-label="{{ config('app.name', 'BusinessSite') }} home">
            <span class="home-brand__logo"><x-application-logo aria-hidden="true" /></span>
            <span class="home-brand__name">{{ config('app.name', 'BusinessSite') }}</span>
        </a>
        <nav class="home-footer__links" aria-label="Footer navigation">
            <a href="#about">About</a>
            <a href="#features">Features</a>
            <a href="#templates">Templates</a>
            <a href="#contact">Contact</a>
            <a href="{{ route('login') }}">Sign In</a>
            <a href="{{ route('register') }}">Create Account</a>
        </nav>
        <div class="home-footer__meta">
            <span>Evidence first. Publish only what you approve.</span>
            <span>© {{ date('Y') }} {{ config('app.name', 'BusinessSite') }}</span>
        </div>
    </footer>
</body>
</html>
