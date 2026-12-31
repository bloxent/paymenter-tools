<?php

namespace Paymenter\Extensions\Others\BloxentTools;

use GdImage;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use ZipArchive;

/**
 * What the tools know about Minecraft: items, recipes, enchantments, patterns and their pictures.
 * Everything comes from the game itself, fetched by this shop from its maker. Nothing of the game travels with this extension.
 */
final class Game
{
    private const string LIST = 'https://piston-meta.mojang.com/mc/game/version_manifest_v2.json';

    private const array HOSTS = ['piston-meta.mojang.com', 'piston-data.mojang.com', 'resources.download.minecraft.net'];

    private const int MOST = 120_000_000;

    /** The languages of the shop and what the game calls them. */
    public const array TONGUES = ['en' => 'en_us', 'ar' => 'ar_sa', 'de' => 'de_de', 'fr' => 'fr_fr', 'es' => 'es_es', 'ru' => 'ru_ru', 'zh' => 'zh_cn'];

    /** Changes when the files are made in another way, so that they are made anew. */
    private const int FORM = 1;

    private ZipArchive $jar;

    /** @var array<string, list<string>> */
    private array $tags = [];

    public static function home(): string
    {
        return storage_path('app/bxtools');
    }

    /** @return array{version: string, form: int, at: string, items: int, recipes: int, enchantments: int, patterns: int}|null */
    public static function now(): ?array
    {
        $is = is_file($file = self::home().'/game.json') ? json_decode((string) file_get_contents($file), true) : null;

        return is_array($is) && ($is['form'] ?? 0) === self::FORM ? $is : null;
    }

    public static function file(string $name): ?string
    {
        $file = self::home().'/'.$name;

        return self::now() !== null && preg_match('/^(items|patterns|font)\.png$|^data-[a-z]{2}\.json$/D', $name) === 1 && is_file($file) ? $file : null;
    }

    /** The newest version, when it is not here yet. */
    public static function fresh(): ?array
    {
        $list = self::get(self::LIST);
        $id = $list['latest']['release'] ?? null;
        $row = collect($list['versions'] ?? [])->firstWhere('id', $id);

        return $row && (self::now()['version'] ?? null) !== $id ? $row : null;
    }

    private static function sure(string $url): string
    {
        $at = parse_url($url);
        if (($at['scheme'] ?? '') !== 'https' || ! in_array($at['host'] ?? '', self::HOSTS, true)) {
            throw new RuntimeException('This does not come from the maker of the game.');
        }

        return $url;
    }

    /** @return array<string, mixed> */
    private static function get(string $url): array
    {
        return (array) Http::connectTimeout(8)->timeout(40)->withUserAgent('Bloxent')->withOptions(['allow_redirects' => false])->get(self::sure($url))->throw()->json();
    }

    private static function load(string $url, string $sum, string $to): void
    {
        Http::connectTimeout(8)->timeout(600)->withUserAgent('Bloxent')->withOptions(['allow_redirects' => false, 'sink' => $to])->get(self::sure($url))->throw();
        if (! hash_equals(strtolower($sum), (string) sha1_file($to))) {
            throw new RuntimeException('The file of the game did not arrive whole.');
        }
    }

    /** Fetches the newest version and makes everything out of it. The old files stay until the new ones are complete. */
    public static function fetch(bool $again = false): ?string
    {
        return Cache::lock('bxtools-game', 900)->get(function () use ($again): ?string {
            $row = $again ? collect(($list = self::get(self::LIST))['versions'])->firstWhere('id', $list['latest']['release']) : self::fresh();
            if (! $row) {
                return null;
            }
            $about = self::get($row['url']);
            $client = $about['downloads']['client'] ?? throw new RuntimeException('This version has no file.');
            if ((int) $client['size'] > self::MOST) {
                throw new RuntimeException('The file of the game is larger than expected.');
            }
            File::ensureDirectoryExists(self::home(), 0700);
            $jar = tempnam(self::home(), 'jar');
            try {
                self::load($client['url'], $client['sha1'], $jar);
                self::make($jar, $row['id'], self::tongues($about['assetIndex']['url'] ?? null));
            } finally {
                @unlink($jar);
            }

            return $row['id'];
        }) ?: null;
    }

    /** The names of things in the languages of the shop. English lies in the file of the game. @return array<string, array<string, string>> */
    private static function tongues(?string $index): array
    {
        $out = [];
        if ($index === null) {
            return $out;
        }
        $all = rescue(fn () => self::get($index)['objects'] ?? [], [], false);
        foreach (self::TONGUES as $ours => $theirs) {
            $sum = $all["minecraft/lang/$theirs.json"]['hash'] ?? null;
            if (is_string($sum) && preg_match('/^[0-9a-f]{40}$/D', $sum)) {
                $words = rescue(fn () => Http::connectTimeout(8)->timeout(60)->withUserAgent('Bloxent')->get(self::sure('https://resources.download.minecraft.net/'.substr($sum, 0, 2)."/$sum"))->throw()->body(), null, false);
                is_string($words) && hash_equals($sum, sha1($words)) && $out[$ours] = (array) json_decode($words, true);
            }
        }

        return $out;
    }

    /** @param array<string, array<string, string>> $words */
    public static function make(string $jar, string $version, array $words = []): void
    {
        $me = new self;
        $me->jar = new ZipArchive;
        if ($me->jar->open($jar, ZipArchive::RDONLY) !== true) {
            throw new RuntimeException('The file of the game cannot be opened.');
        }
        try {
            $me->all($version, $words);
        } finally {
            $me->jar->close();
        }
    }

    private static function bare(string $id): string
    {
        return str_starts_with($id, 'minecraft:') ? substr($id, 10) : $id;
    }

    private function json(string $path): ?array
    {
        $text = $this->jar->getFromName($path);

        return $text === false ? null : json_decode($text, true);
    }

    /** @return list<string> the names of all files right inside a folder, without the end */
    private function names(string $folder, string $end = '.json', bool $deep = false): array
    {
        $out = [];
        for ($i = 0; $i < $this->jar->numFiles; $i++) {
            $name = (string) $this->jar->getNameIndex($i);
            if (str_starts_with($name, $folder) && str_ends_with($name, $end)) {
                $one = substr($name, strlen($folder), -strlen($end));
                ($deep || ! str_contains($one, '/')) && $out[] = $one;
            }
        }
        sort($out);

        return $out;
    }

    /** What a tag stands for. @return list<string> */
    private function tag(string $kind, string $name, int $deep = 0): array
    {
        if (isset($this->tags["$kind/$name"]) || $deep > 12) {
            return $this->tags["$kind/$name"] ?? [];
        }
        $out = [];
        foreach ($this->json("data/minecraft/tags/$kind/$name.json")['values'] ?? [] as $one) {
            $one = is_array($one) ? (string) ($one['id'] ?? '') : $one;
            array_push($out, ...(str_starts_with($one, '#') ? $this->tag($kind, self::bare(substr($one, 1)), $deep + 1) : [self::bare($one)]));
        }

        return $this->tags["$kind/$name"] = array_values(array_unique($out));
    }

    /** One thing, a list of them or a tag. @return list<string> */
    private function things(mixed $is, string $kind = 'item'): array
    {
        $out = [];
        foreach (is_array($is) && array_is_list($is) ? $is : [$is] as $one) {
            // Older versions wrote {"item": …} and {"tag": …}.
            $one = is_array($one) ? (isset($one['tag']) ? '#'.$one['tag'] : (string) ($one['item'] ?? $one['id'] ?? '')) : (string) $one;
            array_push($out, ...(str_starts_with($one, '#') ? $this->tag($kind, self::bare(substr($one, 1))) : [self::bare($one)]));
        }

        return array_values(array_unique(array_filter($out)));
    }

    private function all(string $version, array $words): void
    {
        $english = $this->json('assets/minecraft/lang/en_us.json') ?? [];
        $items = $this->names('assets/minecraft/items/') ?: $this->names('assets/minecraft/models/item/');
        $items = array_values(array_filter($items, fn (string $id): bool => $id !== 'air' && (isset($english["item.minecraft.$id"]) || isset($english["block.minecraft.$id"]))));
        if (count($items) < 500) {
            throw new RuntimeException('This version of the game is built in another way.');
        }
        $at = array_flip($items);
        $this->paint($items);

        $enchantments = [];
        foreach ($this->names('data/minecraft/enchantment/') as $id) {
            $one = $this->json("data/minecraft/enchantment/$id.json");
            $fits = array_values(array_filter(array_map(fn (string $i): ?int => $at[$i] ?? null, $this->things($one['supported_items'] ?? [])), is_int(...)));
            $enchantments[$id] = ['max' => (int) ($one['max_level'] ?? 1), 'fits' => $fits, 'not' => array_values(array_diff($this->things($one['exclusive_set'] ?? [], 'enchantment'), [$id])), 'curse' => in_array($id, $this->tag('enchantment', 'curse'), true)];
        }

        $recipes = [];
        foreach ($this->names('data/minecraft/recipe/', '.json', true) as $name) {
            $one = $this->json("data/minecraft/recipe/$name.json");
            $made = $this->recipe($one ?? [], $at);
            $made && $recipes[$made[0]][] = array_slice($made, 1);
        }
        // The usual way first: what is named like the thing itself, then crafting before the oven.
        foreach ($recipes as &$ways) {
            usort($ways, fn (array $a, array $b): int => [$a[2], count($a[1])] <=> [$b[2], count($b[1])]);
            $ways = array_slice($ways, 0, 6);
        }
        unset($ways);

        $patterns = [];
        foreach ($this->names('data/minecraft/banner_pattern/') as $id) {
            $one = $this->json("data/minecraft/banner_pattern/$id.json");
            $patterns[$id] = ['key' => (string) ($one['translation_key'] ?? "block.minecraft.banner.$id"), 'file' => self::bare((string) ($one['asset_id'] ?? $id))];
        }
        unset($patterns['straight_cross']);
        $patterns = $this->weave($patterns);

        // The letters of the game: which signs stand where on the sheet.
        $letters = [];
        foreach (['default', 'include/default'] as $font) {
            foreach ($this->json("assets/minecraft/font/$font.json")['providers'] ?? [] as $one) {
                ($one['file'] ?? '') === 'minecraft:font/ascii.png' && $letters = $one['chars'];
            }
        }
        $sheet = $letters ? $this->jar->getFromName('assets/minecraft/textures/font/ascii.png') : false;
        $sheet === false ? $letters = [] : self::write('font.png', $sheet);

        $common = ['version' => $version, 'letters' => $letters, 'pack' => $this->json('version.json')['pack_version'] ?? [], 'side' => self::SIDE, 'recipes' => $recipes, 'enchantments' => $enchantments, 'patterns' => array_keys($patterns)];
        foreach (array_keys(self::TONGUES) as $tongue) {
            $say = fn (string ...$keys): string => (function () use ($keys, $tongue, $words, $english): string {
                foreach ([$words[$tongue] ?? [], $english] as $book) {
                    foreach ($keys as $key) {
                        if (isset($book[$key])) {
                            return (string) $book[$key];
                        }
                    }
                }

                return ucfirst(str_replace('_', ' ', substr($keys[0], (int) strrpos($keys[0], '.') + 1)));
            })();
            $mine = $common + ['items' => array_map(fn (string $id): array => [$id, $say("item.minecraft.$id", "block.minecraft.$id")], $items),
                'enchanted' => array_map(fn (string $id): string => $say("enchantment.minecraft.$id"), array_keys($enchantments)),
                'woven' => array_map(fn (array $one): string => self::shared(array_map(fn (string $dye): string => $say($one['key'].".$dye"), array_keys(self::DYES))), array_values($patterns))];
            self::write("data-$tongue.json", (string) json_encode($mine, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        }
        self::write('game.json', (string) json_encode(['version' => $version, 'form' => self::FORM, 'at' => now()->toIso8601String(), 'items' => count($items), 'recipes' => array_sum(array_map('count', $recipes)), 'enchantments' => count($enchantments), 'patterns' => count($patterns), 'side' => self::SIDE, 'faces' => array_filter(array_map(fn (array $one): ?int => $at[$one[0]] ?? null, Kit::ALL), is_int(...))]));
    }

    /** "Black Cross" and "White Cross" have "Cross" in common, wherever the colour stands in a language. @param list<string> $all */
    private static function shared(array $all): string
    {
        $words = str_contains($all[0], ' ');
        $split = fn (string $one): array => $words ? explode(' ', $one) : mb_str_split(str_replace('色', '', $one));
        $many = array_count_values(array_merge(...array_map(fn (string $one): array => array_unique($split($one)), $all)));
        // A word most of the sixteen share belongs to the pattern; the rest is the colour.
        $said = implode($words ? ' ' : '', array_filter($split($all[0]), fn (string $one): bool => $many[$one] >= 12));

        return $said === '' ? $all[0] : mb_strtoupper(mb_substr($said, 0, 1)).mb_substr($said, 1);
    }

    private static function write(string $name, string $text): void
    {
        File::ensureDirectoryExists(self::home(), 0700);
        $new = self::home()."/$name.new";
        if (file_put_contents($new, $text) !== strlen($text) || ! rename($new, self::home()."/$name")) {
            throw new RuntimeException('There is no room for the pictures of the game.');
        }
    }

    /** What comes out, how many of it, what goes in and how. @return array{int, int, list<array{int, int, int}>, int}|null */
    private function recipe(array $one, array $at): ?array
    {
        $how = array_search(self::bare((string) ($one['type'] ?? '')), ['crafting_shaped', 'crafting_shapeless', 'crafting_transmute', 'smithing_transform', 'smelting', 'blasting'], true);
        $result = $one['result'] ?? null;
        $id = self::bare((string) (is_array($result) ? ($result['id'] ?? $result['item'] ?? '') : $result));
        if ($how === false || ! isset($at[$id])) {
            return null;
        }
        $parts = [];
        $take = function (mixed $is, int $times = 1) use (&$parts, $at): bool {
            $all = array_values(array_filter(array_map(fn (string $i): ?int => $at[$i] ?? null, $this->things($is)), is_int(...)));
            if ($all === []) {
                return false;
            }
            // Of planks of any wood stands one here, and that there are others.
            $parts[$all[0]] = [$all[0], ($parts[$all[0]][1] ?? 0) + $times, count($all)];

            return true;
        };
        $good = match ($how) {
            0 => (function () use ($one, $take): bool {
                $count = array_count_values(str_split(str_replace(' ', '', implode('', (array) ($one['pattern'] ?? [])))));
                foreach ($count as $sign => $times) {
                    if (! isset($one['key'][$sign]) || ! $take($one['key'][$sign], $times)) {
                        return false;
                    }
                }

                return $count !== [];
            })(),
            1 => (function () use ($one, $take): bool {
                foreach ((array) ($one['ingredients'] ?? []) as $is) {
                    if (! $take($is)) {
                        return false;
                    }
                }

                return ($one['ingredients'] ?? []) !== [];
            })(),
            2 => $take($one['input'] ?? null) && $take($one['material'] ?? null),
            3 => $take($one['template'] ?? null) && $take($one['base'] ?? null) && $take($one['addition'] ?? null),
            default => $take($one['ingredient'] ?? null),
        };

        return $good ? [$at[$id], (int) (is_array($result) ? ($result['count'] ?? 1) : ($one['count'] ?? 1)), array_values($parts), (int) $how] : null;
    }

    private const int SIDE = 32;

    /** Which picture an item shows. The model of a block leads to one of its sides. */
    private function picture(string $id): ?string
    {
        $model = $this->first($this->json("assets/minecraft/items/$id.json")['model'] ?? []) ?? "item/$id";
        for ($i = 0; $i < 8 && $model !== null; $i++) {
            $is = $this->json('assets/minecraft/models/'.self::bare($model).'.json');
            $all = ($all ?? []) + array_map(fn (mixed $one): string => is_array($one) ? (string) ($one['sprite'] ?? '') : (string) $one, (array) ($is['textures'] ?? []));
            $model = isset($is['parent']) ? (string) $is['parent'] : null;
        }
        foreach (['layer0', 'beacon', 'all', 'front', 'north', 'cross', 'plant', 'side', 'texture', 'pane', 'wall', 'rail', 'fan', 'wool', 'end', 'top', 'particle', ...array_keys($all ?? [])] as $key) {
            $one = $all[$key] ?? '';
            for ($i = 0; $i < 5 && str_starts_with($one, '#'); $i++) {
                $one = $all[substr($one, 1)] ?? '';
            }
            if ($one !== '' && $one[0] !== '#') {
                return self::bare($one);
            }
        }

        return null;
    }

    /** The first model that is named, however deep the choice goes. The usual look comes before that of a feast. */
    private function first(mixed $is): ?string
    {
        if (! is_array($is)) {
            return null;
        }
        // Some things look different in the hand: the look in the bag is the right one here.
        foreach (($is['property'] ?? '') === 'minecraft:display_context' && is_array($is['cases'] ?? null) ? $is['cases'] : [] as $case) {
            if (is_array($case) && in_array('gui', (array) ($case['when'] ?? []), true)) {
                return $this->first($case['model'] ?? null);
            }
        }
        foreach (['model', 'base', 'fallback', 'on_false', 'models', 'entries', 'cases'] as $key) {
            $one = $is[$key] ?? null;
            if (is_string($one)) {
                return $one;
            }
            foreach (is_array($one) && array_is_list($one) ? $one : [$one] as $deep) {
                if (($found = $this->first($deep)) !== null) {
                    return $found;
                }
            }
        }

        return null;
    }

    private function image(string $path): ?GdImage
    {
        $bytes = $this->jar->getFromName("assets/minecraft/textures/$path.png");
        $image = $bytes === false ? false : @imagecreatefromstring($bytes);
        if ($image === false) {
            return null;
        }
        imagepalettetotruecolor($image);

        return $image;
    }

    private static function clear(int $width, int $height): GdImage
    {
        $sheet = imagecreatetruecolor($width, $height);
        imagealphablending($sheet, false);
        imagesavealpha($sheet, true);
        imagefill($sheet, 0, 0, (int) imagecolorallocatealpha($sheet, 0, 0, 0, 127));

        return $sheet;
    }

    private static function save(GdImage $sheet, string $name): void
    {
        ob_start();
        imagepng($sheet, null, 9);
        self::write($name, (string) ob_get_clean());
    }

    /** All items on one sheet, 32 beside each other, as they are in the game: sixteen dots wide. */
    private function paint(array $items): void
    {
        $sheet = self::clear(self::SIDE * 16, (int) ceil(count($items) / self::SIDE) * 16);
        foreach ($items as $i => $id) {
            [$x, $y] = [($i % self::SIDE) * 16, intdiv($i, self::SIDE) * 16];
            if ($this->body($sheet, $id, $x, $y)) {
                continue;
            }
            $path = $this->picture($id);
            $image = ($path !== null ? $this->image($path) : null) ?? $this->image("item/$id") ?? $this->image("block/$id");
            if ($image) {
                // Things that move have their pictures below each other: the first one counts.
                $wide = min(imagesx($image), imagesy($image));
                imagecopyresampled($sheet, $image, $x, $y, 0, 0, 16, 16, $wide, $wide);
                // Grass and leaves are grey in the files and get their colour in the game.
                $green = ['short_grass' => 1, 'tall_grass' => 1, 'fern' => 1, 'large_fern' => 1, 'vine' => 1, 'lily_pad' => 1, 'bush' => 1, 'oak_leaves' => 1, 'jungle_leaves' => 1, 'acacia_leaves' => 1, 'dark_oak_leaves' => 1, 'mangrove_leaves' => 1, 'birch_leaves' => 1, 'spruce_leaves' => 1][$id] ?? null;
                $green && self::tint($sheet, $x, $y, [0x7C, 0xBD, 0x4B]);
            }
        }
        self::save($sheet, 'items.png');
    }

    public const array DYES = ['white' => 0xF9FFFE, 'orange' => 0xF9801D, 'magenta' => 0xC74EBD, 'light_blue' => 0x3AB3DA, 'yellow' => 0xFED83D, 'lime' => 0x80C71F, 'pink' => 0xF38BAA, 'gray' => 0x474F52, 'light_gray' => 0x9D9D97, 'cyan' => 0x169C9C, 'purple' => 0x8932B8, 'blue' => 0x3C44AA, 'brown' => 0x835432, 'green' => 0x5E7C16, 'red' => 0xB02E26, 'black' => 0x1D1D21];

    /** Chests, beds, banners and heads are bodies in the game, not flat pictures. Here stands their front, cut out of the skin the game puts on them. */
    private function body(GdImage $sheet, string $id, int $x, int $y): bool
    {
        // From where in the skin (of 64 dots), and to where in the picture.
        [$skin, $cuts, $dye] = match (true) {
            in_array($id, ['chest', 'trapped_chest', 'ender_chest'], true) => ['chest/'.['chest' => 'normal', 'trapped_chest' => 'trapped', 'ender_chest' => 'ender'][$id], [[14, 14, 14, 5, 1, 1, 14, 5], [14, 33, 14, 10, 1, 6, 14, 10], [1, 1, 2, 4, 7, 4, 2, 4]], null],
            str_ends_with($id, '_bed') => ['bed/'.substr($id, 0, -4), [[6, 6, 16, 16, 4, 0, 8, 8], [6, 28, 16, 16, 4, 8, 8, 8]], null],
            str_ends_with($id, '_banner') && isset(self::DYES[substr($id, 0, -7)]) => ['banner/base', [[1, 1, 20, 40, 4, 0, 8, 16]], self::DYES[substr($id, 0, -7)]],
            in_array($id, ['skeleton_skull', 'wither_skeleton_skull'], true) => ['skeleton/'.substr($id, 0, -6), [[8, 8, 8, 8, 2, 2, 12, 12]], null],
            in_array($id, ['zombie_head', 'creeper_head', 'piglin_head'], true) => [substr($id, 0, -5).'/'.substr($id, 0, -5), [[8, 8, $id === 'piglin_head' ? 10 : 8, 8, 2, 2, 12, 12]], null],
            $id === 'player_head' => ['player/wide/steve', [[8, 8, 8, 8, 2, 2, 12, 12]], null],
            default => [null, [], null],
        };
        $image = $skin === null ? null : $this->image("entity/$skin");
        if (! $image) {
            return false;
        }
        $dot = imagesx($image) / 64;
        foreach ($cuts as [$a, $b, $w, $h, $to, $down, $wide, $high]) {
            imagecopyresampled($sheet, $image, $x + $to, $y + $down, (int) ($a * $dot), (int) ($b * $dot), $wide, $high, (int) ($w * $dot), (int) ($h * $dot));
        }
        $dye === null || self::tint($sheet, $x, $y, [$dye >> 16, $dye >> 8 & 255, $dye & 255]);

        return true;
    }

    private static function tint(GdImage $sheet, int $x, int $y, array $by): void
    {
        for ($a = $x; $a < $x + 16; $a++) {
            for ($b = $y; $b < $y + 16; $b++) {
                $c = imagecolorsforindex($sheet, (int) imagecolorat($sheet, $a, $b));
                imagesetpixel($sheet, $a, $b, (int) imagecolorallocatealpha($sheet, intdiv($c['red'] * $by[0], 255), intdiv($c['green'] * $by[1], 255), intdiv($c['blue'] * $by[2], 255), $c['alpha']));
            }
        }
    }

    /** The front of every pattern beside each other, 20 by 40 dots. The first one is the plain cloth. */
    private function weave(array $patterns): array
    {
        $patterns = ['base' => $patterns['base'] ?? ['key' => 'block.minecraft.banner.base', 'file' => 'base']] + $patterns;
        $images = array_filter(array_map(fn (array $one): ?GdImage => $this->image('entity/banner/'.$one['file']), $patterns));
        $patterns = array_intersect_key($patterns, $images);
        $sheet = self::clear(max(1, count($images)) * 20, 40);
        $i = 0;
        foreach ($patterns as $id => $one) {
            $wide = imagesx($images[$id]) / 64;
            imagecopyresampled($sheet, $images[$id], $i++ * 20, 0, (int) $wide, (int) $wide, 20, 40, (int) (20 * $wide), (int) (40 * $wide));
        }
        self::save($sheet, 'patterns.png');

        return $patterns;
    }
}
