<div class="bxt-two">
    <section class="bx-box bx-stack">
        <div class="bxt-screen"><canvas x-ref="view" height="26"></canvas></div>
        <label class="bxt-field"><span>{{ __('bxtools::t.your_text') }}</span><input x-model="s.text" maxlength="200"></label>
        <div class="bxt-field"><span>{{ __('bxtools::t.stops') }}</span><div class="bxt-set"><template x-for="(c, i) in s.stops" :key="i"><span class="bxt-line" style="gap: .2rem"><input type="color" x-model="s.stops[i]" :aria-label="'{{ __('bxtools::t.colour') }} ' + (i + 1)"><button type="button" class="bx-link" x-show="s.stops.length > 1" @click="s.stops.splice(i, 1)" aria-label="{{ __('bxtools::t.away') }}"><x-ri-close-line class="size-4" aria-hidden="true" /></button></span></template><button type="button" class="bxt-key" x-show="s.stops.length < 8" @click="s.stops.push('#ffffff')">{{ __('bxtools::t.more_colour') }}</button></div></div>
        <div class="bxt-set">@foreach ([['#ff5f6d', '#ffc371'], ['#36d1dc', '#5b86e5'], ['#a8e063', '#56ab2f'], ['#f953c6', '#b91d73'], ['#ff5555', '#ffaa00', '#ffff55', '#55ff55', '#55ffff', '#ff55ff']] as $i => $set2)<button type="button" class="bxt-key" style="padding: .3rem" aria-label="{{ __('bxtools::t.example') }} {{ $i + 1 }}" @click="s.stops = {{ Js::from($set2) }}">@foreach ($set2 as $c)<i style="width: 1.1rem; height: 1.5rem; border-radius: .25rem; background: {{ $c }}"></i>@endforeach</button>@endforeach</div>
        <div class="bxt-set">@foreach (['bold', 'italic', 'under'] as $word)<button type="button" class="bxt-key" x-bind:aria-pressed="s.{{ $word }}" @click="s.{{ $word }} = !s.{{ $word }}">{{ __("bxtools::t.$word") }}</button>@endforeach</div>
    </section>
    @include('bxtools::result', ['ways' => ['amp' => '&#rrggbb', 'bukkit' => '&x&r&r…', 'section' => '§x§r§r…', 'mini' => 'MiniMessage', 'json' => 'JSON']])
</div>
