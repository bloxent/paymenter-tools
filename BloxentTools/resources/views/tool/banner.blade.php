<div class="bxt-two">
    <section class="bx-box bx-stack">
        <div class="bxt-field"><span>{{ __('bxtools::t.cloth') }}</span><div class="bxt-dyes"><template x-for="(c, k) in DYES" :key="k"><button type="button" class="bxt-dye" :style="`--dye:${c}`" :aria-pressed="s.base === k" :title="called2(k + '_dye')" :aria-label="called2(k + '_dye')" @click="s.base = k"></button></template></div></div>
        <div class="bxt-field"><span>{{ __('bxtools::t.next_colour') }}</span><div class="bxt-dyes"><template x-for="(c, k) in DYES" :key="k"><button type="button" class="bxt-dye" :style="`--dye:${c}`" :aria-pressed="colour === k" :title="called2(k + '_dye')" :aria-label="called2(k + '_dye')" @click="colour = k"></button></template></div></div>
        <div class="bxt-field"><span>{{ __('bxtools::t.put_pattern') }}</span><div class="bxt-patterns"><template x-for="(k, i) in game.patterns" :key="k"><button type="button" x-show="i > 0" :title="called(k)" :aria-label="called(k)" :disabled="s.has.length > 15" @click="put(k)"><canvas :data-pattern="i"></canvas></button></template></div></div>
    </section>
    <div class="bx-stack">
        <section class="bx-box bx-stack"><div class="bxt-banner"><canvas x-ref="view"></canvas></div>
            <ol class="bx-stack is-close"><template x-for="(h, i) in s.has" :key="i + h[0]"><li class="bxt-line"><i class="bxt-dye" style="width: 1.2rem; height: 1.2rem; cursor: default" :style="`--dye:${DYES[h[1]]}`"></i><span class="is-long" x-text="called(h[0])"></span><button type="button" class="bx-link" x-show="i" @click="up(i)" aria-label="{{ __('bxtools::t.up') }}"><x-ri-arrow-up-line class="size-5" aria-hidden="true" /></button><button type="button" class="bx-link" @click="s.has.splice(i, 1)" aria-label="{{ __('bxtools::t.away') }}"><x-ri-close-line class="size-5" aria-hidden="true" /></button></li></template></ol>
            <p class="bx-quiet" x-show="s.has.length > 6" x-cloak>{{ __('bxtools::t.six_patterns') }}</p>
            <label class="bxt-line"><input type="checkbox" x-model="s.shield"><span>{{ __('bxtools::t.as_shield') }}</span></label><div class="bxt-fields">@include('bxtools::who')@include('bxtools::version', ['new' => '1.20.5', 'old' => '1.13 – 1.20.4'])</div></section>
        @include('bxtools::result', ['put' => __('bxtools::t.put_command')])
    </div>
</div>
