<section class="home-template-library" id="templates" aria-labelledby="home-template-title" data-template-gallery>
    <div class="home-template-library__heading">
        <div>
            <p class="home-eyebrow"><span></span> A library of visual directions</p>
            <h2 id="home-template-title">Explore Templates</h2>
            <p>Find a starting point for your business. Each preview is a design direction, not a claim about your business.</p>
        </div>
        <span class="home-template-library__count">12 distinct concepts</span>
    </div>

    <div class="home-template-rows" aria-label="Continuously moving website template previews">
        @foreach ([0, 1, 2] as $row)
            <div class="home-template-row {{ $row === 1 ? 'home-template-row--reverse' : '' }}" data-template-row>
                <div class="home-template-row__track">
                    @foreach ([false, true] as $isDuplicate)
                        <div class="home-template-row__set" @if ($isDuplicate) aria-hidden="true" inert @endif>
                            @foreach ($templates as $index => $template)
                                @if ($index % 3 === $row)
                                    @include('partials.home-template-card', ['template' => $template, 'interactive' => false])
                                @endif
                            @endforeach
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>

    <div class="home-template-filters" role="group" aria-label="Filter templates by category">
        <button type="button" data-template-filter="all" aria-pressed="true">All templates</button>
        <button type="button" data-template-filter="food" aria-pressed="false">Food &amp; drink</button>
        <button type="button" data-template-filter="property" aria-pressed="false">Property</button>
        <button type="button" data-template-filter="wellness" aria-pressed="false">Health &amp; wellness</button>
        <button type="button" data-template-filter="creative" aria-pressed="false">Creative</button>
        <button type="button" data-template-filter="learning" aria-pressed="false">Learning</button>
        <button type="button" data-template-filter="services" aria-pressed="false">Services</button>
    </div>

    <div class="home-template-grid" data-template-grid>
        @foreach ($templates as $template)
            @include('partials.home-template-card', ['template' => $template, 'interactive' => true])
        @endforeach
    </div>
    <p class="home-template-library__note">Choose a design direction to preselect a supported visual category. Generated websites use your reviewed business details; the preview itself is not copied as a finished website.</p>

    <dialog class="home-template-dialog" data-template-dialog aria-labelledby="home-template-dialog-title">
        <div class="home-template-dialog__header">
            <div>
                <p class="home-eyebrow"><span></span> Design preview</p>
                <h2 id="home-template-dialog-title" data-dialog-title></h2>
                <span class="home-template-dialog__category" data-dialog-category></span>
            </div>
            <button class="home-template-dialog__close" type="button" data-template-close aria-label="Close preview">×</button>
        </div>
        <div class="home-template-dialog__art" data-dialog-art></div>
        <p class="home-template-dialog__description" data-dialog-description></p>
        <p class="home-template-dialog__note">This concept sets a supported visual category in business setup. Published website content remains based on verified facts.</p>
        <div class="home-template-dialog__actions">
            <a class="home-button home-button--primary" data-dialog-use href="{{ route('businesses.create') }}">Use This Design <span aria-hidden="true">→</span></a>
            <button class="home-button home-button--outline" type="button" data-template-close>Back to templates</button>
        </div>
    </dialog>
</section>
