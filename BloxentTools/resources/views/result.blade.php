{{-- What came out: copy it, send the link, or put it on the own server. $ways: tabs for the way it is written. $put: what the server gets. --}}
@php use Paymenter\Extensions\Others\BloxentTools\Place; @endphp
<section class="bx-box bx-stack">
    <h2 class="bx-head">{{ $head ?? __(($silent ?? false) ? 'bxtools::t.to_save' : 'bxtools::t.result') }}</h2>
    @isset($ways)<div class="bxt-set" role="group" aria-label="{{ __('bxtools::t.written') }}">@foreach ($ways as $key => $said)<button type="button" class="bxt-key" x-bind:aria-pressed="{{ $on ?? 'w' }} === '{{ $key }}'" @click="{{ $on ?? 'w' }} = '{{ $key }}'">{{ $said }}</button>@endforeach</div>@endisset
    @unless ($silent ?? false)<pre class="bxt-code" tabindex="0" x-show="text" x-text="text"></pre><p class="bx-quiet" x-show="!text" x-cloak>{{ __('bxtools::t.nothing_yet') }}</p>@endunless
    {{ $slot ?? '' }}
    <div class="bxt-set">
        @unless ($silent ?? false)<button type="button" class="bxt-key is-go" x-bind:disabled="!text" @click="copy(text)" x-text="copied === 'text' ? @js(__('bxtools::t.copied')) : @js(__('bxtools::t.copy'))"></button>@endunless
        @isset($load)<button type="button" class="bxt-key {{ ($silent ?? false) ? 'is-go' : '' }}" @click="load()" x-bind:disabled="!ready">{{ $load }}</button>@endisset
        @unless ($alone ?? false)<button type="button" class="bxt-key" @click="link()" x-text="copied === 'link' ? @js(__('bxtools::t.copied')) : @js(__('bxtools::t.share'))"></button>@endunless
    </div>
    @if (isset($put) && Place::ready())
    <div class="bx-in bx-stack is-close">
        @if ((array) $set['servers'])
        <div class="bxt-line" style="flex-wrap: wrap"><label class="bxt-field is-long" style="min-width: 11rem"><span>{{ __('bxtools::t.my_server') }}</span><select x-model="server">@foreach ((array) $set['servers'] as $id => $said)<option value="{{ $id }}">{{ $said }}</option>@endforeach</select></label>
            <button type="button" class="bxt-key" style="align-self: end" x-show="!asking" x-bind:disabled="!ready || sending" @click="asking = true">{{ __('bxtools::t.put') }}</button></div>
        <div class="bx-stack is-close" x-show="asking" x-cloak role="status"><p>{{ $put }}</p><div class="bxt-set"><button type="button" class="bxt-key is-go" @click="send()">{{ __('bxtools::t.put_yes') }}</button><button type="button" class="bxt-key" @click="asking = false">{{ __('bxtools::t.put_no') }}</button></div></div>
        @elseif (auth()->guest())
        <p class="bx-quiet"><a class="bx-link" href="{{ route('login') }}">{{ __('bxtools::t.sign_in') }}</a> {{ __('bxtools::t.sign_in_why') }}</p>
        @else
        <p class="bx-quiet">{{ __('bxtools::t.no_server') }}</p>
        @endif
    </div>
    @endif
</section>
