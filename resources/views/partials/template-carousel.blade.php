@php
    $templateCategories = $templateCategories ?? [
        ['title' => 'Restaurant', 'style' => 'restaurant'],
        ['title' => 'E-commerce', 'style' => 'commerce'],
        ['title' => 'Real Estate', 'style' => 'property'],
        ['title' => 'Healthcare', 'style' => 'health'],
        ['title' => 'Education', 'style' => 'education'],
        ['title' => 'Portfolio', 'style' => 'portfolio'],
    ];
@endphp

<section class="auth-template-showcase" aria-labelledby="auth-templates-title">
    <div class="auth-template-showcase__heading">
        <div>
            <span class="auth-template-showcase__eyebrow">A head start for every idea</span>
            <h2 id="auth-templates-title">A few directions to get started</h2>
        </div>
        <span class="auth-template-showcase__note"><span></span> A little inspiration, always in motion</span>
    </div>

    <div class="auth-template-window" aria-label="Continuously moving website category previews">
        <div class="auth-template-track">
            @foreach ([false, true] as $isDuplicate)
                <div class="auth-template-set" @if ($isDuplicate) aria-hidden="true" @endif>
                    @foreach ($templateCategories as $index => $category)
                        @php
                            $title = $category['title'];
                            $style = $category['style'];
                        @endphp
                        <article class="auth-template-card auth-template-card--{{ $style }}">
                            <div class="auth-template-card__art" aria-hidden="true">
                                <span class="auth-template-art__ambient"></span>
                                @if ($style === 'restaurant')
                                    <span class="auth-template-art__plate"><i></i></span>
                                    <span class="auth-template-art__cutlery"></span>
                                    <span class="auth-template-art__table"></span>
                                @elseif ($style === 'commerce')
                                    <span class="auth-template-art__product auth-template-art__product--one"></span>
                                    <span class="auth-template-art__product auth-template-art__product--two"></span>
                                    <span class="auth-template-art__product auth-template-art__product--three"></span>
                                @elseif ($style === 'property')
                                    <span class="auth-template-art__building auth-template-art__building--one"></span>
                                    <span class="auth-template-art__building auth-template-art__building--two"></span>
                                    <span class="auth-template-art__building auth-template-art__building--three"></span>
                                @elseif ($style === 'health')
                                    <span class="auth-template-art__cross"><i></i></span>
                                    <span class="auth-template-art__health-panel"></span>
                                    <span class="auth-template-art__health-orbit"></span>
                                @elseif ($style === 'education')
                                    <span class="auth-template-art__book auth-template-art__book--one"></span>
                                    <span class="auth-template-art__book auth-template-art__book--two"></span>
                                    <span class="auth-template-art__education-spark"></span>
                                @elseif ($style === 'bakery')
                                    <span class="auth-template-art__bakery-bread"></span>
                                    <span class="auth-template-art__bakery-croissant"></span>
                                    <span class="auth-template-art__bakery-table"></span>
                                @elseif ($style === 'coffee')
                                    <span class="auth-template-art__coffee-cup"><i></i></span>
                                    <span class="auth-template-art__coffee-beans"></span>
                                    <span class="auth-template-art__coffee-table"></span>
                                @else
                                    <span class="auth-template-art__portfolio-shape auth-template-art__portfolio-shape--one"></span>
                                    <span class="auth-template-art__portfolio-shape auth-template-art__portfolio-shape--two"></span>
                                    <span class="auth-template-art__portfolio-frame"></span>
                                @endif
                                <span class="auth-template-card__browser">
                                    <i></i><i></i><i></i>
                                    <span class="auth-template-browser__title">{{ $title }}</span>
                                    <span class="auth-template-browser__line"></span>
                                    <span class="auth-template-browser__button"></span>
                                </span>
                            </div>
                            <div class="auth-template-card__caption">
                                <span class="auth-template-card__index">{{ sprintf('%02d', $index + 1) }}</span>
                                <h3>{{ $title }}</h3>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endforeach
        </div>
    </div>
</section>
