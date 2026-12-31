<div class="bxt-two">
    <section class="bx-box bx-stack">
        <div class="bxt-line"><i class="bxt-thing" style="--w: 3rem" :style="face(s.item)"></i><strong class="is-long" x-text="called2(s.item)"></strong><button type="button" class="bxt-key" @click="picking = !picking" x-text="picking ? @js(__('bxtools::t.done')) : @js(__('bxtools::t.other_item'))"></button></div>
        <div class="bx-stack" x-show="picking" x-cloak>@include('bxtools::things', ['said' => __('bxtools::t.which_item'), 'chosen' => 's.item'])</div>
        <ul class="bx-stack is-close"><template x-for="e in rows" :key="e.id"><li class="bxt-line" :style="off(e) && 'opacity: .45'"><span class="is-long" x-text="e.name"></span><input type="number" min="0" :max="s.all ? 255 : e.max" :value="s.has[e.id] ?? 0" :disabled="off(e)" :aria-label="e.name" @change="level(e.id, Math.min($event.target.value, s.all ? 255 : e.max)); $event.target.value = s.has[e.id] ?? 0"><button type="button" class="bxt-key" :disabled="off(e)" @click="level(e.id, s.has[e.id] === e.max ? 0 : e.max); $el.previousElementSibling.value = s.has[e.id] ?? 0" x-text="s.has[e.id] === e.max ? @js(__('bxtools::t.none')) : @js(__('bxtools::t.most')) + ' ' + e.max"></button></li></template></ul>
        <label class="bxt-line"><input type="checkbox" x-model="s.all"><span>{{ __('bxtools::t.beyond') }}</span></label>
    </section>
    <div class="bx-stack is-stay"><section class="bx-box bx-stack"><label class="bxt-field"><span>{{ __('bxtools::t.item_name') }}</span><input x-model="s.name" maxlength="60"></label><label class="bxt-line"><input type="checkbox" x-model="s.whole"><span>{{ __('bxtools::t.unbreakable') }}</span></label><div class="bxt-fields">@include('bxtools::who')@include('bxtools::version', ['new' => '1.21.5', 'mid' => '1.20.5 – 1.21.4', 'old' => '1.13 – 1.20.4'])</div></section>
        @include('bxtools::result', ['put' => __('bxtools::t.put_command')])</div>
</div>
