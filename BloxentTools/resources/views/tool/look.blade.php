<div class="bx-stack">
    <form class="bx-box bxt-fields" style="grid-template-columns: repeat(auto-fit, minmax(min(100%, 12rem), 1fr))" @submit.prevent="find()">
        <label class="bxt-field"><span>{{ __('bxtools::t.address') }}</span><input class="is-code" x-model="s.address" maxlength="255" placeholder="play.example.com" autocomplete="off" autocapitalize="off" spellcheck="false" required></label>
        <label class="bxt-field"><span>{{ __('bxtools::t.edition') }}</span><select x-model="s.kind"><option value="java">Java</option><option value="bedrock">Bedrock</option></select></label>
        <button type="submit" class="bxt-key is-go" x-bind:disabled="busy" x-text="busy ? @js(__('bxtools::t.looking')) : @js(__('bxtools::t.look'))"></button>
    </form>
    <p class="bx-box bx-state is-bad" x-show="wrong" x-cloak x-text="wrong" role="status"></p>
    <section class="bx-box bx-stack" x-show="found" x-cloak><template x-if="found"><div class="bx-stack">
        <p class="bx-state is-good">{{ __('bxtools::t.is_up') }}</p>
        <div class="bxt-screen"><div class="bxt-server"><template x-if="found.icon"><img :src="found.icon" alt=""></template><template x-if="!found.icon"><i></i></template><div><p><b x-text="found.host"></b> <span x-text="number(found.players) + ' / ' + number(found.most)"></span></p><canvas x-ref="view" height="44"></canvas></div></div></div>
        <dl class="bx-facts"><div><dt>{{ __('bxtools::t.players') }}</dt><dd class="bxt-num" x-text="number(found.players) + ' / ' + number(found.most)"></dd></div><div><dt>{{ __('bxtools::t.version') }}</dt><dd><bdi x-text="found.version || '?'"></bdi></dd></div><div><dt>{{ __('bxtools::t.from_here') }}</dt><dd class="bxt-num" x-text="found.ms + ' ms'"></dd></div><div><dt>{{ __('bxtools::t.leads_to') }}</dt><dd class="bxt-num" x-text="found.ip + ':' + found.port"></dd></div><div><dt>SRV</dt><dd x-text="found.srv ? @js(__('bxtools::t.yes')) : @js(__('bxtools::t.no'))"></dd></div></dl>
        <p x-show="found.sample.length"><span class="bx-quiet">{{ __('bxtools::t.playing') }}</span> <bdi x-text="found.sample.join(', ')"></bdi></p>
        <div class="bxt-set"><button type="button" class="bxt-key" @click="link()" x-text="copied ? @js(__('bxtools::t.copied')) : @js(__('bxtools::t.share'))"></button></div>
    </div></template></section>
</div>
