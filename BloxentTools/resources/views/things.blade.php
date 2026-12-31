<label class="bxt-field"><span>{{ $said }}</span><input type="search" x-model.debounce.150ms="find" placeholder="{{ __('bxtools::t.search_item') }}"></label>
<div class="bxt-things"><template x-for="one in hits" :key="one.id"><button type="button" :title="one.name" :aria-label="one.name" @isset($chosen) :aria-pressed="{{ $chosen }} === one.id" @endisset @click="pick(one.at)"><i class="bxt-thing" :style="face(one.id)"></i></button></template></div>
<p class="bx-quiet" x-show="!hits.length" x-cloak>{{ __('bxtools::t.no_item') }}</p>
