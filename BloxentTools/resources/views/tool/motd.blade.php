<div class="bxt-two">
    <section class="bx-box bx-stack">
        <div class="bxt-screen"><div class="bxt-server"><i></i><div><p>{{ __('bxtools::t.your_server') }} <span>12/60</span></p><canvas x-ref="view" height="44"></canvas></div></div></div>
        <label class="bxt-field"><span>{{ __('bxtools::t.line_one') }}</span><input class="is-code" x-ref="a" x-model="s.a" maxlength="400" @focus="on = 'a'" spellcheck="false"></label>
        <label class="bxt-field"><span>{{ __('bxtools::t.line_two') }}</span><input class="is-code" x-ref="b" x-model="s.b" maxlength="400" @focus="on = 'b'" spellcheck="false"></label>
        <div class="bxt-dyes" role="group" aria-label="{{ __('bxtools::t.colour') }}"><template x-for="(c, i) in COLOURS" :key="i"><button type="button" class="bxt-dye" :style="`--dye:${c}`" :title="NAMES[i]" :aria-label="NAMES[i]" @mousedown.prevent @click="add('&' + i.toString(16))"></button></template></div>
        <div class="bxt-set">@foreach (['l' => 'bold', 'o' => 'italic', 'n' => 'under', 'm' => 'strike', 'k' => 'magic', 'r' => 'plain'] as $sign => $word)<button type="button" class="bxt-key" @mousedown.prevent @click="add('&{{ $sign }}')">{{ __("bxtools::t.$word") }}</button>@endforeach<button type="button" class="bxt-key" @click="middle()">{{ __('bxtools::t.middle') }}</button></div>
        <div class="bxt-line" style="flex-wrap: wrap"><input type="color" x-model="from" aria-label="{{ __('bxtools::t.from') }}"><input type="color" x-model="to" aria-label="{{ __('bxtools::t.to') }}"><button type="button" class="bxt-key" @mousedown.prevent @click="shade()">{{ __('bxtools::t.shade') }}</button></div>
        <p class="bx-state is-wait" x-show="wide" x-cloak>{{ __('bxtools::t.too_wide') }}</p>
        <p class="bx-quiet" x-show="own" x-cloak>{{ __('bxtools::t.own_colours') }}</p>
    </section>
    @include('bxtools::result', ['ways' => ['amp' => 'server.properties', 'mini' => 'MiniMessage'], 'put' => __('bxtools::t.put_motd')])
</div>
