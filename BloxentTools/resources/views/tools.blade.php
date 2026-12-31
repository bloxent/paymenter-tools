@php use Paymenter\Extensions\Others\BloxentTools\Kit; $sheet = $game ? route('bxtools.game', ['file' => 'items.png', 'v' => substr(md5($game['version'].$game['at']), 0, 8)]) : null; @endphp
<div class="bx bx-page">
    @include('bxtools::kit')@include('bxtools::style')
    <header class="bx-text bx-stack is-close"><h1 class="bx-title">{{ __('bxtools::t.title') }}</h1><p class="bx-quiet">{{ __('bxtools::t.about') }}</p></header>
    <ul class="bx-grid" style="--bx-min: 19rem">
        @foreach ($names as $name)
        <li wire:key="tool-{{ $name }}" style="display: grid"><a class="bx-box bxt-card" href="{{ route('bxtools.one', $name) }}" wire:navigate>
            @if ($sheet && isset($game['faces'][$name]))<i class="bxt-thing" aria-hidden="true" style="background-image: url({{ $sheet }}); --x: {{ $game['faces'][$name] % $game['side'] }}; --y: {{ intdiv($game['faces'][$name], $game['side']) }}"></i>@else<x-dynamic-component :component="Kit::ALL[$name][1]" aria-hidden="true" />@endif
            <span class="bx-stack is-close"><strong class="bx-head">{{ __("bxtools::t.name_$name") }}</strong><span class="bx-quiet">{{ __("bxtools::t.short_$name") }}</span></span></a></li>
        @endforeach
    </ul>
    <p class="bx-quiet">{{ __('bxtools::t.not_official') }}</p>
    <script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@type' => 'ItemList', 'name' => __('bxtools::t.title'), 'itemListElement' => array_map(fn (string $one, int $i): array => ['@type' => 'ListItem', 'position' => $i + 1, 'name' => __("bxtools::t.name_$one"), 'url' => route('bxtools.one', $one)], $names, array_keys($names))], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
</div>
