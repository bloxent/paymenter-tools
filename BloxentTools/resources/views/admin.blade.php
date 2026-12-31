@php use Paymenter\Extensions\Others\BloxentTools\Admin\Pages\Tools; use Paymenter\Extensions\Others\BloxentTools\Kit; $say = fn (string $key): string => __("bxtools::t.$key", [], 'en'); @endphp
<x-filament-panels::page>
@include('bxtools::look')
<div class="bxy">
    <div class="bxy-set" role="tablist">@foreach (Tools::TABS as $key => $name)<button type="button" role="tab" class="bxy-key" aria-selected="{{ $on === $key ? 'true' : 'false' }}" wire:click="$set('tab', '{{ $key }}')">{{ $name }}</button>@endforeach</div>

    @if ($on === 'tools')
    <section class="bxy-box"><div class="bxy-row"><h2>Tools on your site</h2><a class="bxy-key" href="{{ route('bxtools.all') }}" target="_blank" rel="noopener">Open the page</a></div>
        <p class="bxy-soft">Every open tool has a page of its own that search engines find. {{ $bridge ? 'Signed-in customers put what they made on their server with one press.' : 'With the Bridge extension, customers can also put what they made on their server with one press.' }}</p>
        <ul class="bxy-list">@foreach ($order as $name => $open)<li wire:key="tool-{{ $name }}"><div class="bxy-row"><div><strong>{{ $say("name_$name") }}</strong><p class="bxy-soft">{{ $say("short_$name") }}@if (Kit::ALL[$name][2] && ! $game) It opens when the data of the game is here.@endif</p></div>
            <div class="bxy-set" style="gap: .5rem; flex-wrap: nowrap"><span class="bxy-state {{ $open ? 'is-on' : 'is-off' }}">{{ $open ? 'Open' : 'Closed' }}</span>@if ($may)<button type="button" class="bxy-key" wire:click="flip('{{ $name }}')">{{ $open ? 'Close' : 'Open' }}</button><button type="button" class="bxy-key" wire:click="move('{{ $name }}', -1)" @disabled($loop->first) aria-label="Move {{ $say("name_$name") }} up">Up</button><button type="button" class="bxy-key" wire:click="move('{{ $name }}', 1)" @disabled($loop->last) aria-label="Move {{ $say("name_$name") }} down">Down</button>@endif</div></div></li>@endforeach</ul></section>
    @elseif ($on === 'goods')
    <section class="bxy-box"><h2>What the memory finder recommends</h2><p class="bxy-soft">The smallest product with enough memory is shown. The numbers come from the settings of each product. Change one, or write 0 for a product that should never be recommended.</p>
        <form wire:submit="keep" style="display: grid; gap: 1rem"><div class="bxy-wide"><table><thead><tr><th>Product</th><th>Category</th><th>Memory in GB</th></tr></thead><tbody>@foreach ($products as $one)<tr wire:key="product-{{ $one->id }}"><td>{{ $one->name }}@if ($one->hidden) <span class="bxy-soft">hidden</span>@endif</td><td>{{ $one->category?->name }}</td><td><div class="bxy-fields"><input type="text" inputmode="decimal" style="width: 7rem" wire:model="memory.{{ $one->id }}" aria-label="Memory of {{ $one->name }} in GB" @disabled(! $may)></div></td></tr>@endforeach</tbody></table></div>
        @if ($may)<div><x-filament::button type="submit">Save</x-filament::button></div>@endif</form></section>
    @elseif ($on === 'numbers')
    <div class="bxy-set">@foreach ([7 => '7 days', 30 => '30 days', 90 => '90 days', 365 => 'A year'] as $n => $name)<button type="button" class="bxy-key" aria-pressed="{{ $span === $n ? 'true' : 'false' }}" wire:click="$set('days', {{ $n }})">{{ $name }}</button>@endforeach</div>
    <section class="bxy-box"><h2>How often the tools are used</h2><p class="bxy-soft">Only counted, never who. Search engines are left out.</p>
        @if ($rows->isEmpty())<p>Nobody has opened a tool in this time.</p>@else<div class="bxy-wide"><table><thead><tr><th>Tool</th><th class="is-sum">Opened</th><th class="is-sum">Used</th><th class="is-sum">Put on a server</th></tr></thead><tbody>@foreach ($rows as $one)<tr><td>{{ $say("name_$one->name") }}</td><td class="is-sum">{{ number_format($one->seen) }}</td><td class="is-sum">{{ number_format($one->used) }}</td><td class="is-sum">{{ number_format($one->sent) }}</td></tr>@endforeach</tbody></table></div>@endif</section>
    @else
    <section class="bxy-box"><div class="bxy-row"><h2>Items, recipes, enchantments and patterns</h2><span class="bxy-state {{ $game ? 'is-on' : ($wrong ? 'is-bad' : 'is-wait') }}">{{ $game ? 'Minecraft '.$game['version'] : ($wrong ? 'Did not work' : 'Not here yet') }}</span></div>
        <p class="bxy-soft">Your shop fetches them from Mojang and looks for a new version every Wednesday night. They lie only in your shop.</p>
        @if ($game)<dl class="bxy-facts"><dt>Items</dt><dd>{{ number_format($game['items']) }}</dd><dt>Recipes</dt><dd>{{ number_format($game['recipes']) }}</dd><dt>Enchantments</dt><dd>{{ $game['enchantments'] }}</dd><dt>Banner patterns</dt><dd>{{ $game['patterns'] - 1 }}</dd><dt>Made</dt><dd>{{ \Carbon\Carbon::parse($game['at'])->format('j M Y, H:i') }}</dd>@if ($looked)<dt>Last looked</dt><dd>{{ \Carbon\Carbon::parse($looked)->format('j M Y, H:i') }}</dd>@endif</dl>@endif
        @if ($wrong)<p class="bxy-state is-bad">{{ $wrong }}</p>@endif
        @if (! Kit::$set['game'])<p>Fetching is turned off in the settings of this extension.</p>@elseif ($may)<div><x-filament::button color="gray" wire:click="renew" wire:loading.attr="disabled">{{ $game ? 'Fetch it again' : 'Fetch it now' }}</x-filament::button></div>@endif</section>
    @endif
    <p class="bxy-by">Tools by <a href="https://zrzur.com" target="_blank" rel="noopener">zrzur.com</a></p>
</div>
</x-filament-panels::page>
