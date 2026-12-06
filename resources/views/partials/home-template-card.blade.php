@php($interactive = $interactive ?? true)
<article class="home-template-card home-template-card--{{ $template['slug'] }} {{ $interactive ? '' : 'home-template-card--moving' }}" @if ($interactive) data-template-card data-template-group="{{ $template['group'] }}" @endif>
    <div class="home-template-card__art" aria-hidden="true">
        <div class="home-template-card__browser">
            <span class="home-template-card__browser-dots"><i></i><i></i><i></i></span>
            <span class="home-template-card__browser-name">{{ $template['name'] }}</span>
            <span class="home-template-card__browser-nav"></span>
        </div>
        <div class="home-template-card__mockup">
            <div class="home-template-card__mockup-copy">
                <span class="home-template-card__mockup-kicker">{{ $template['name'] }}</span>
                <span class="home-template-card__mockup-title"></span>
                <span class="home-template-card__mockup-line"></span>
                <span class="home-template-card__mockup-button"></span>
            </div>
            <div class="home-template-card__mockup-scene">
                <span class="home-template-card__scene-shape home-template-card__scene-shape--one"></span>
                <span class="home-template-card__scene-shape home-template-card__scene-shape--two"></span>
                <span class="home-template-card__scene-shape home-template-card__scene-shape--three"></span>
            </div>
            <div class="home-template-card__mockup-footer">
                <span></span><span></span><span></span>
            </div>
        </div>
    </div>
    <div class="home-template-card__body">
        <div class="home-template-card__meta">
            <span class="home-template-card__category">{{ $template['category'] }}</span>
            <h3>{{ $template['name'] }}</h3>
            <p>{{ $template['description'] }}</p>
        </div>
        @if ($interactive)
            <div class="home-template-card__actions">
                <button
                    class="home-template-card__preview"
                    type="button"
                    data-template-preview
                    data-template-name="{{ $template['name'] }}"
                    data-template-category="{{ $template['category'] }}"
                    data-template-description="{{ $template['description'] }}"
                >Preview Design</button>
                <a class="home-template-card__use" href="{{ route('businesses.create', ['template' => $template['slug']]) }}">Use This Design <span aria-hidden="true">→</span></a>
            </div>
        @endif
    </div>
</article>
