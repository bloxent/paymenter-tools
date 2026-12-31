<div class="bxt-two">
    <section class="bx-box bx-stack">
        <div class="bxt-field"><span>{{ __('bxtools::t.kind') }}</span><div class="bxt-set">@foreach (['plain', 'plugins', 'mods'] as $kind)<button type="button" class="bxt-key" x-bind:aria-pressed="s.kind === '{{ $kind }}'" @click="s.kind = '{{ $kind }}'">{{ __("bxtools::t.kind_$kind") }}</button>@endforeach</div></div>
        <label class="bxt-field"><span class="bxt-line"><span class="is-long">{{ __('bxtools::t.at_once') }}</span><b class="bxt-num" x-text="s.players"></b></span><input type="range" min="1" max="200" x-model.number="s.players"></label>
        <label class="bxt-field" x-show="s.kind !== 'plain'"><span class="bxt-line"><span class="is-long" x-text="s.kind === 'mods' ? @js(__('bxtools::t.how_many_mods')) : @js(__('bxtools::t.how_many_plugins'))"></span><b class="bxt-num" x-text="s.many"></b></span><input type="range" min="0" max="400" step="5" x-model.number="s.many"></label>
        <label class="bxt-field"><span class="bxt-line"><span class="is-long">{{ __('bxtools::t.view') }}</span><b class="bxt-num" x-text="s.view"></b></span><input type="range" min="4" max="32" x-model.number="s.view"></label>
    </section>
    <section class="bx-box bx-stack"><div><p class="bx-quiet">{{ __('bxtools::t.you_need') }}</p><p class="bxt-big bxt-num" x-text="number(need) + ' GB'"></p></div><p class="bx-quiet">{{ __('bxtools::t.guess') }}</p>
        <template x-if="fits"><div class="bx-in bx-stack is-close"><p class="bx-quiet">{{ __('bxtools::t.fits') }}</p><div class="bxt-line" style="flex-wrap: wrap"><div class="is-long"><strong x-text="fits.name"></strong><p class="bx-quiet"><span class="bxt-num" x-text="number(+(fits.memory / 1024).toFixed(1)) + ' GB'"></span>, <bdi x-text="fits.price"></bdi></p></div><a class="bxt-key is-go" :href="fits.url">{{ __('bxtools::t.see') }}</a></div></div></template>
        <template x-if="!fits && set.goods.length"><p>{{ __('bxtools::t.fits_none') }}</p></template>
        <div class="bxt-set"><button type="button" class="bxt-key" @click="link()" x-text="copied ? @js(__('bxtools::t.copied')) : @js(__('bxtools::t.share'))"></button></div></section>
</div>
