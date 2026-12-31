<div class="bxt-two">
    <section class="bx-box bx-stack">
        <ul class="bx-stack is-close"><template x-for="(w, i) in s.want" :key="w[0]"><li class="bxt-line"><i class="bxt-thing" :style="face(w[0])"></i><span class="is-long" x-text="called2(w[0])"></span><input type="number" min="1" max="1000000" x-model.number="w[1]" :aria-label="called2(w[0])"><button type="button" class="bx-link" @click="s.want.splice(i, 1)" aria-label="{{ __('bxtools::t.away') }}"><x-ri-close-line class="size-5" aria-hidden="true" /></button></li></template></ul>
        @include('bxtools::things', ['said' => __('bxtools::t.what_build')])
    </section>
    <div class="bx-stack">
        <section class="bx-box bx-stack"><h2 class="bx-head">{{ __('bxtools::t.you_gather') }}</h2><p class="bx-quiet" x-show="!list.length">{{ __('bxtools::t.nothing_yet') }}</p>
            <ul class="bx-stack is-close"><template x-for="row in list" :key="row.at"><li class="bxt-line"><i class="bxt-thing" :style="face(row.id)"></i><span class="is-long"><b class="bxt-num" x-text="number(row.many)"></b> <span x-text="called2(row.id)"></span><span class="bx-quiet" x-show="row.kinds > 1"> {{ __('bxtools::t.or_alike') }}</span><small class="bx-quiet bxt-num" x-show="row.many > stack(row.id)"><span style="display: block" x-text="packed(row.many, row.id)"></span></small></span><button type="button" class="bx-link" x-show="row.can" @click="s.open = { ...s.open, [row.id]: true }">{{ __('bxtools::t.split') }}</button></li></template></ul>
            <button type="button" class="bx-link bx-fit" x-show="Object.keys(s.open).length" x-cloak @click="s.open = {}">{{ __('bxtools::t.split_not') }}</button>
            <div class="bxt-set"><button type="button" class="bxt-key is-go" @click="copy(text)" x-text="copied === 'text' ? @js(__('bxtools::t.copied')) : @js(__('bxtools::t.copy'))"></button><button type="button" class="bxt-key" @click="link()" x-text="copied === 'link' ? @js(__('bxtools::t.copied')) : @js(__('bxtools::t.share'))"></button></div></section>
    </div>
</div>
