<?php

namespace Paymenter\Extensions\Others\BloxentTools;

use App\Models\Product;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;

/** Which tools there are, which are open and how much they are used. */
final class Kit
{
    /** Name => [thing of the game that stands on its card, icon while that is not here, needs the data of the game]. */
    public const array ALL = [
        'motd' => ['name_tag', 'ri-text', false],
        'colours' => ['pink_dye', 'ri-palette-line', false],
        'icon' => ['painting', 'ri-image-line', false],
        'look' => ['spyglass', 'ri-search-eye-line', false],
        'person' => ['player_head', 'ri-user-3-line', false],
        'memory' => ['redstone_block', 'ri-ram-2-line', false],
        'flags' => ['lever', 'ri-terminal-line', false],
        'pack' => ['brush', 'ri-folder-zip-line', false],
        'materials' => ['crafting_table', 'ri-stack-line', true],
        'enchant' => ['enchanted_book', 'ri-magic-line', true],
        'recipe' => ['book', 'ri-layout-grid-line', true],
        'banner' => ['white_banner', 'ri-flag-line', true],
        'fireworks' => ['firework_rocket', 'ri-rocket-line', false],
        'nether' => ['obsidian', 'ri-map-pin-line', false],
        'ticks' => ['clock', 'ri-time-line', false],
    ];

    /** @var array{menu: bool, game: bool} */
    public static array $set = ['menu' => true, 'game' => true];

    /** @return array<string, bool> every tool in the order of the owner, and whether it is open */
    public static function order(): array
    {
        $rows = rescue(fn () => DB::table('ext_bxtools_tools')->orderBy('sort')->pluck('is_on', 'name')->map(fn ($on): bool => (bool) $on)->all(), [], false);

        return array_intersect_key($rows, self::ALL) + array_fill_keys(array_keys(self::ALL), true);
    }

    /** @return list<string> */
    public static function open(): array
    {
        return array_keys(array_filter(self::order()));
    }

    /** @param array<string, bool> $order */
    public static function save(array $order): void
    {
        $rows = [];
        foreach (array_intersect_key($order, self::ALL) as $name => $on) {
            $rows[] = ['name' => $name, 'is_on' => (bool) $on, 'sort' => count($rows)];
        }
        DB::table('ext_bxtools_tools')->upsert($rows, ['name'], ['is_on', 'sort']);
    }

    /** One more. Nothing about who it was. */
    public static function count(string $name, string $what): void
    {
        if (! in_array($what, ['seen', 'used', 'sent'], true) || preg_match('/bot|crawl|spider|slurp|preview|curl|wget|python|headless/i', (string) request()->userAgent()) || request()->userAgent() === null) {
            return;
        }
        rescue(fn () => DB::table('ext_bxtools_days')->upsert([['day' => now()->toDateString(), 'name' => $name, $what => 1]], ['day', 'name'], [$what => DB::raw("$what + 1")]), null, false);
    }

    /** Memory of every product in MB: from the settings of its server, or what the owner says. 0 = never recommend. @return array<int, int> */
    public static function memory(): array
    {
        $own = rescue(fn () => DB::table('ext_bxtools_goods')->pluck('memory', 'product_id')->map(fn ($n): int => (int) $n)->all(), [], false);
        $set = Setting::where(['settingable_type' => (new Product)->getMorphClass(), 'key' => 'memory'])->get()->mapWithKeys(fn (Setting $one): array => [(int) $one->settingable_id => (int) $one->value])->filter(fn (int $n): bool => $n > 0)->all();

        // A shop with many games: only what is called Minecraft, as long as something is called that.
        $named = Product::with('category')->whereKey(array_keys($set))->get()->filter(fn (Product $one): bool => str_contains(mb_strtolower($one->name.' '.$one->category?->full_slug.' '.$one->category?->name), 'minecraft'))->modelKeys();
        $named && $set = array_replace(array_fill_keys(array_keys($set), 0), array_intersect_key($set, array_flip($named)));

        return $own + $set;
    }

    /** What can be recommended. @return list<array{name: string, url: string, memory: int, price: string}> */
    public static function goods(): array
    {
        $memory = array_filter(self::memory());

        return Product::whereKey(array_keys($memory))->where('hidden', false)->whereHas('category')->with('category', 'plans.prices')->get()
            ->filter(fn (Product $one): bool => $one->stock === null || $one->stock > 0)
            ->map(function (Product $one) use ($memory): ?array {
                $price = rescue(fn () => $one->price(), null, false);

                return $price && $price->available ? ['name' => $one->name, 'url' => route('products.show', [$one->category, $one->slug]), 'memory' => $memory[$one->id], 'price' => (string) $price] : null;
            })->filter()->sortBy('memory')->values()->all();
    }
}
