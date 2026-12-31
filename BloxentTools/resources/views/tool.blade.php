@php
    use Paymenter\Extensions\Others\BloxentTools\Place;
    $title = __("bxtools::t.name_$name"); $asks = [[__("bxtools::t.ask_$name"), __("bxtools::t.answer_$name")]];
    $facts = ['@context' => 'https://schema.org', '@graph' => [
        ['@type' => 'WebApplication', 'name' => $title, 'url' => route('bxtools.one', $name), 'description' => __("bxtools::t.about_$name"), 'applicationCategory' => 'GameApplication', 'operatingSystem' => 'Any', 'browserRequirements' => 'JavaScript', 'inLanguage' => app()->getLocale(), 'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => config('settings.default_currency') ?: 'EUR']],
        ['@type' => 'FAQPage', 'mainEntity' => array_map(fn (array $one): array => ['@type' => 'Question', 'name' => $one[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $one[1]]], $asks)],
        ['@type' => 'BreadcrumbList', 'itemListElement' => [['@type' => 'ListItem', 'position' => 1, 'name' => __('bxtools::t.title'), 'item' => route('bxtools.all')], ['@type' => 'ListItem', 'position' => 2, 'name' => $title]]],
    ]];
@endphp
<div class="bx bx-page">
    @include('bxtools::kit')@include('bxtools::style')
    @assets
    <script src="{{ route('bxtools.js', ['v' => substr(md5_file(base_path('extensions/Others/BloxentTools/resources/tools.js')), 0, 8)]) }}"></script>
    @endassets
    <header class="bx-text bx-stack is-close"><a class="bx-link bx-fit" href="{{ route('bxtools.all') }}" wire:navigate>{{ __('bxtools::t.all') }}</a><h1 class="bx-title">{{ $title }}</h1><p>{{ __("bxtools::t.about_$name") }}</p></header>
    @if ($must && ! $game)
    <section class="bx-box"><p>{{ __('bxtools::t.not_ready') }}</p></section>
    @else
    <div class="bxt" wire:ignore x-data="bxTool('{{ $name }}', {{ Js::from($set) }})">
        <section class="bx-box" x-show="!loaded"><p x-text="said || @js(__('bxtools::t.loading'))">{{ __('bxtools::t.loading') }}</p></section>
        <template x-if="loaded"><div>@include("bxtools::tool.$name")</div></template>
    </div>
    @endif
    <section class="bx-box bx-text bxt-ask">@foreach ($asks as [$ask, $answer])<div><h2 class="bx-head">{{ $ask }}</h2><p>{{ $answer }}</p></div>@endforeach</section>
    @if ($others)
    <section class="bx-stack"><h2 class="bx-head">{{ __('bxtools::t.others') }}</h2><ul class="bx-grid" style="--bx-min: 14rem">@foreach ($others as $one)<li wire:key="other-{{ $one }}" style="display: grid"><a class="bx-box bx-stack is-close bxt-card" style="display: flex" href="{{ route('bxtools.one', $one) }}" wire:navigate><strong>{{ __("bxtools::t.name_$one") }}</strong><span class="bx-quiet">{{ __("bxtools::t.short_$one") }}</span></a></li>@endforeach</ul></section>
    @endif
    <p class="bx-quiet">{{ __('bxtools::t.not_official') }}</p>
    <script type="application/ld+json">{!! json_encode($facts, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
</div>
