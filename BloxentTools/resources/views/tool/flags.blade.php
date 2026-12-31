<div class="bxt-two">
    <section class="bx-box bx-stack">
        <label class="bxt-field"><span class="bxt-line"><span class="is-long">{{ __('bxtools::t.memory') }}</span><b class="bxt-num" x-text="s.gb + ' GB'"></b></span><input type="range" min="1" max="32" x-model.number="s.gb"><small>{{ __('bxtools::t.memory_less') }}</small></label>
        <div class="bxt-field"><span>{{ __('bxtools::t.clean') }}</span><div class="bxt-set">@foreach (['even', 'low', 'plain'] as $kind)<button type="button" class="bxt-key" x-bind:aria-pressed="s.kind === '{{ $kind }}'" @click="s.kind = '{{ $kind }}'">{{ __("bxtools::t.clean_$kind") }}</button>@endforeach</div>@foreach (['even', 'low', 'plain'] as $kind)<small x-show="s.kind === '{{ $kind }}'">{{ __("bxtools::t.clean_{$kind}_why") }}</small>@endforeach</div>
        <label class="bxt-field"><span>{{ __('bxtools::t.jar') }}</span><input class="is-code" x-model="s.jar" maxlength="80" spellcheck="false"></label>
        <label class="bxt-line"><input type="checkbox" x-model="s.window"><span>{{ __('bxtools::t.window') }}</span></label>
    </section>
    @include('bxtools::result')
</div>
