<div class="bxt-two">
    <section class="bx-box bx-stack">
        <label class="bxt-drop" x-data="{ over: false }" :class="over && 'is-over'" @dragover.prevent="over = true" @dragleave="over = false" @drop.prevent="over = false; file($event)"><input type="file" accept=".zip,application/zip" @change="file($event)"><strong x-text="busy ? @js(__('bxtools::t.reading')) : name || @js(__('bxtools::t.drop_pack'))"></strong><span class="bx-quiet" x-text="size ? size_(size) : @js(__('bxtools::t.stays_here'))"></span></label>
        <p class="bx-state is-good" x-show="top === true" x-cloak>{{ __('bxtools::t.pack_good') }}</p><p class="bx-state is-bad" x-show="top === false" x-cloak>{{ __('bxtools::t.pack_deep') }}</p>
        <label class="bxt-field"><span>{{ __('bxtools::t.pack_url') }}</span><input class="is-code" type="url" x-model="s.url" maxlength="480" placeholder="https://" spellcheck="false"><small>{{ __('bxtools::t.pack_url_why') }}</small></label>
        <label class="bxt-line"><input type="checkbox" x-model="s.must"><span>{{ __('bxtools::t.pack_must') }}</span></label>
    </section>
    @include('bxtools::result', ['alone' => true, 'put' => __('bxtools::t.put_pack')])
</div>
