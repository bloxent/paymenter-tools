<div class="bxt-two">
    <section class="bx-box bx-stack"><h2 class="bx-head">{{ __('bxtools::t.overworld') }}</h2><div class="bxt-fields">@foreach (['x', 'y', 'z'] as $k)<label class="bxt-field"><span>{{ strtoupper($k) }}</span><input type="number" x-model.number="s.{{ $k }}"></label>@endforeach</div>
        <h2 class="bx-head">{{ __('bxtools::t.nether') }}</h2><div class="bxt-fields"><label class="bxt-field"><span>X</span><input type="number" :value="there('x')" @change="back('x', $event.target.value)"></label><label class="bxt-field"><span>Y</span><input type="number" :value="height" readonly></label><label class="bxt-field"><span>Z</span><input type="number" :value="there('z')" @change="back('z', $event.target.value)"></label></div>
        <p class="bx-quiet">{{ __('bxtools::t.nether_how') }}</p></section>
    <div class="bx-stack"><section class="bx-box"><dl class="bx-facts"><div><dt>{{ __('bxtools::t.way_over') }}</dt><dd class="bxt-num" x-text="number(saved[0])"></dd></div><div><dt>{{ __('bxtools::t.way_nether') }}</dt><dd class="bxt-num" x-text="number(saved[1])"></dd></div></dl></section>@include('bxtools::result', ['head' => __('bxtools::t.jump')])</div>
</div>
