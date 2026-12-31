<div class="bxt-two">
    <section class="bx-box bx-stack">
        <div class="bxt-set"><template x-for="(x, i) in s.stars" :key="i"><button type="button" class="bxt-key" :aria-pressed="on === i" @click="on = i" x-text="@js(__('bxtools::t.star')) + ' ' + (i + 1)"></button></template><button type="button" class="bxt-key" x-show="s.stars.length < 7" @click="more()">{{ __('bxtools::t.more_star') }}</button><button type="button" class="bxt-key" x-show="s.stars.length > 1" @click="less(on)">{{ __('bxtools::t.away') }}</button></div>
        <div class="bxt-field"><span>{{ __('bxtools::t.shape') }}</span><div class="bxt-set">@foreach (['small_ball', 'large_ball', 'star', 'creeper', 'burst'] as $shape)<button type="button" class="bxt-key" x-bind:aria-pressed="star.shape === '{{ $shape }}'" @click="star.shape = '{{ $shape }}'">{{ __("bxtools::t.shape_$shape") }}</button>@endforeach</div></div>
        @foreach (['colours' => 'colours', 'fades' => 'fades'] as $list => $word)<div class="bxt-field"><span>{{ __("bxtools::t.$word") }}</span><div class="bxt-dyes"><template x-for="(n, k) in FIRE" :key="k"><button type="button" class="bxt-dye" :style="`--dye:${hex(n)}`" :aria-pressed="star.{{ $list }}.includes(k)" :title="k.replace('_', ' ')" :aria-label="k.replace('_', ' ')" @click="flip(star.{{ $list }}, k)"></button></template></div></div>@endforeach
        <label class="bxt-line"><input type="checkbox" x-model="star.trail"><span>{{ __('bxtools::t.trail') }}</span></label><label class="bxt-line"><input type="checkbox" x-model="star.twinkle"><span>{{ __('bxtools::t.twinkle') }}</span></label>
    </section>
    <div class="bx-stack">
        <section class="bx-box bx-stack"><div class="bxt-screen" style="padding: 0; overflow: hidden; background: #0e1020"><canvas x-ref="view" style="aspect-ratio: 8 / 5"></canvas></div><div class="bxt-set"><button type="button" class="bxt-key" @click="fire()">{{ __('bxtools::t.fire') }}</button></div><div class="bxt-fields"><label class="bxt-field"><span>{{ __('bxtools::t.flight') }}</span><select x-model.number="s.flight"><option value="1">1</option><option value="2">2</option><option value="3">3</option></select></label>@include('bxtools::who')@include('bxtools::version', ['new' => '1.20.5', 'old' => '1.13 – 1.20.4'])</div></section>
        @include('bxtools::result', ['put' => __('bxtools::t.put_command')])
    </div>
</div>
