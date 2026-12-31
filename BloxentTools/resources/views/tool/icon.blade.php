<div class="bxt-two">
    <section class="bx-box bx-stack">
        <label class="bxt-drop" x-data="{ over: false }" :class="over && 'is-over'" @dragover.prevent="over = true" @dragleave="over = false" @drop.prevent="over = false; file($event)"><input type="file" accept="image/*" @change="file($event)"><strong x-text="name || @js(__('bxtools::t.drop_picture'))"></strong><span class="bx-quiet">{{ __('bxtools::t.stays_here') }}</span></label>
        <div class="bxt-set">@foreach (['cover' => 'cut', 'contain' => 'whole'] as $key => $word)<button type="button" class="bxt-key" x-bind:aria-pressed="s.fit === '{{ $key }}'" @click="s.fit = '{{ $key }}'">{{ __("bxtools::t.$word") }}</button>@endforeach<button type="button" class="bxt-key" x-bind:aria-pressed="!s.soft" @click="s.soft = !s.soft">{{ __('bxtools::t.pixels') }}</button></div>
        <label class="bxt-line"><input type="checkbox" :checked="s.back !== ''" @change="s.back = $event.target.checked ? '#2b2d38' : ''"><span>{{ __('bxtools::t.behind') }}</span><input type="color" x-show="s.back !== ''" x-model="s.back" aria-label="{{ __('bxtools::t.colour') }}"></label>
    </section>
    <div class="bx-stack">
        <section class="bx-box bx-stack" x-show="ready" x-cloak><div class="bxt-screen"><div class="bxt-server"><img :src="data" alt=""><div><p>{{ __('bxtools::t.your_server') }} <span>12/60</span></p></div></div></div><img :src="data" alt="{{ __('bxtools::t.name_icon') }}" style="width: 12rem; height: 12rem; image-rendering: pixelated; margin-inline: auto"></section>
        @include('bxtools::result', ['silent' => true, 'alone' => true, 'load' => __('bxtools::t.load_icon'), 'put' => __('bxtools::t.put_icon')])
    </div>
</div>
