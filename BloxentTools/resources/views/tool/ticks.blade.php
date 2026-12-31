<div class="bxt-two">
    <section class="bx-box bxt-fields">@foreach (['ticks' => 1, 'seconds' => 20, 'minutes' => 1200, 'hours' => 72000, 'game_days' => 24000, 'redstone' => 2] as $word => $by)<label class="bxt-field"><span>{{ __("bxtools::t.$word") }}</span><input type="number" min="0" step="any" :value="as({{ $by }})" @change="set1({{ $by }}, $event.target.value)"></label>@endforeach</section>
    <div class="bx-stack"><section class="bx-box"><dl class="bx-facts"><div><dt>{{ __('bxtools::t.repeaters') }}</dt><dd class="bxt-num" x-text="number(repeaters)"></dd></div></dl></section>@include('bxtools::result', ['head' => __('bxtools::t.in_function')])</div>
</div>
