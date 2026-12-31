<?php

namespace Paymenter\Extensions\Others\BloxentTools;

use App\Models\Service;
use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;
use Paymenter\Extensions\Servers\BloxentBridge\Line;
use Paymenter\Extensions\Servers\BloxentBridge\Models\Link;
use Throwable;

/** Puts what somebody made with a tool on their own server, through Bridge. The panel looks at the rights itself. */
final class Place
{
    private const int ROOM = 60_000;

    public static function ready(): bool
    {
        return class_exists(Link::class);
    }

    /** @return array<int, string> the servers of this person that have files to write to */
    public static function servers(?User $user): array
    {
        if ($user === null || ! self::ready()) {
            return [];
        }

        return rescue(fn () => Link::with('service.product', 'server')->where('state', Link::READY)->whereHas('service', fn ($q) => $q->where('user_id', $user->id)->where('status', Service::STATUS_ACTIVE))->limit(50)->get()
            ->filter(fn (Link $one): bool => in_array('files', $one->parts(), true))->mapWithKeys(fn (Link $one): array => [$one->service_id => $one->service->label])->all(), [], false);
    }

    /** @param array<string, mixed> $data */
    public static function put(User $user, int $service, string $kind, array $data): string
    {
        if (! isset(self::servers($user)[$service])) {
            throw new Refused('put_gone');
        }
        if (! RateLimiter::attempt("bxtools-put:$user->id", 20, fn (): bool => true, 300)) {
            throw new Refused('slow');
        }
        $link = Link::with('server', 'service')->where('service_id', $service)->firstOrFail();
        $ask = function (string $what, array $with = []) use ($link, $user): array {
            try {
                return $link->line()->ask('desk', ['service' => $link->number, 'what' => $what, 'with' => $with, 'person' => Line::person($user), 'ip' => request()->ip()], 20);
            } catch (Throwable $e) {
                throw new Refused('put_silent');
            }
        };

        return match ($kind) {
            'motd' => self::lines($ask, ['motd' => self::line($data['text'] ?? null, 1200)]),
            'pack' => self::lines($ask, self::pack($data)),
            'icon' => self::icon($ask, $data['picture'] ?? null),
            'recipe' => self::recipe($ask, $data),
            'command' => self::command($link, $user, $data['line'] ?? null),
            default => throw new Refused('put_wrong'),
        };
    }

    private static function line(mixed $text, int $most): string
    {
        if (! is_string($text) || $text === '' || strlen($text) > $most || preg_match('/[^\x20-\x7e]/', $text)) {
            throw new Refused('put_wrong');
        }

        return $text;
    }

    /** @return array<string, string> */
    private static function pack(array $data): array
    {
        $url = self::line($data['url'] ?? null, 500);
        $sum = strtolower(self::line($data['sum'] ?? null, 40));
        if (! str_starts_with($url, 'https://') || filter_var($url, FILTER_VALIDATE_URL) === false || str_contains($url, '\\') || preg_match('/^[0-9a-f]{40}$/D', $sum) !== 1) {
            throw new Refused('put_wrong');
        }

        return ['resource-pack' => strtr($url, [':' => '\\:', '=' => '\\=', '#' => '\\#', '!' => '\\!']), 'resource-pack-sha1' => $sum, 'require-resource-pack' => ($data['must'] ?? false) === true ? 'true' : 'false'];
    }

    /** Lines of server.properties. Everything else in the file stays as it is. @param array<string, string> $set */
    private static function lines(callable $ask, array $set): string
    {
        $text = self::settings($ask);
        $end = str_contains($text, "\r\n") ? "\r\n" : "\n";
        foreach ($set as $key => $value) {
            $new = "$key=$value";
            $find = '/^[ \t]*'.preg_quote($key, '/').'[ \t]*[=:][^\r\n]*/m';
            $text = preg_match($find, $text) ? (string) preg_replace_callback($find, fn (): string => $new, $text, 1) : rtrim($text, "\r\n").$end.$new.$end;
        }
        $ask('write', ['file' => '/server.properties', 'text' => base64_encode($text)]);

        return 'put_restart';
    }

    private static function settings(callable $ask): string
    {
        // The panel does not say whether a file is missing or the machine: the list of files does.
        $there = array_column(array_column((array) ($ask('files', ['directory' => '/'])['data']['data'] ?? []), 'attributes'), 'name');
        $text = in_array('server.properties', $there, true) ? base64_decode((string) ($ask('read', ['file' => '/server.properties'])['text'] ?? ''), true) : false;
        // A server that never ran has an empty file or none: then the game would not know the rest.
        if ($text === false || preg_match('/^[ \t]*(server-port|level-name|motd|max-players)[ \t]*[=:]/m', $text) !== 1) {
            throw new Refused('put_no_game');
        }

        return $text;
    }

    private static function icon(callable $ask, mixed $picture): string
    {
        $bytes = is_string($picture) && strlen($picture) < self::ROOM * 2 ? base64_decode($picture, true) : false;
        $is = $bytes === false || strlen($bytes) > self::ROOM ? false : @getimagesizefromstring($bytes);
        if (! $is || $is[0] !== 64 || $is[1] !== 64 || $is[2] !== IMAGETYPE_PNG) {
            throw new Refused('put_wrong');
        }
        self::settings($ask);
        $ask('write', ['file' => '/server-icon.png', 'text' => base64_encode($bytes)]);

        return 'put_restart';
    }

    private static function recipe(callable $ask, array $data): string
    {
        $name = $data['name'] ?? null;
        $recipe = is_array($data['recipe'] ?? null) ? (string) json_encode($data['recipe'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) : '';
        $mark = is_array($data['mark'] ?? null) ? (string) json_encode($data['mark'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) : '';
        if (! is_string($name) || preg_match('/^[a-z0-9_]{1,40}$/D', $name) !== 1 || strlen($recipe) < 20 || strlen($recipe) > 8000 || strlen($mark) > 1000 || ! isset($data['recipe']['type'], $data['mark']['pack'])) {
            throw new Refused('put_wrong');
        }
        $world = preg_match('/^[ \t]*level-name[ \t]*[=:][ \t]*([^\r\n]*)/m', self::settings($ask), $is) ? trim($is[1]) : 'world';
        if ($world === '' || str_contains($world, '..') || preg_match('/[\\\\\x00-\x1f:*?"<>|]/', $world) || str_starts_with($world, '/')) {
            throw new Refused('put_no_game');
        }
        $folder = "/$world/datapacks/shop_recipes";
        // Before 1.21 the folder was called recipes.
        $kinds = array_values(array_intersect(['recipe', 'recipes'], (array) ($data['folders'] ?? []))) ?: ['recipe'];
        // The panel looks into a folder before it writes there, so all folders come first. One that is there stays as it is.
        foreach ($kinds as $one) {
            $ask('folder', ['root' => '/', 'name' => ltrim("$folder/data/shop/$one", '/')]);
        }
        $ask('write', ['file' => "$folder/pack.mcmeta", 'text' => base64_encode($mark)]);
        foreach ($kinds as $one) {
            $ask('write', ['file' => "$folder/data/shop/$one/$name.json", 'text' => base64_encode($recipe)]);
        }

        return 'put_reload';
    }

    private static function command(Link $link, User $user, mixed $line): string
    {
        $line = is_string($line) ? ltrim(trim($line), '/') : '';
        // Only what the tools make, for one named player: not a console by another door.
        if (strlen($line) > 4000 || preg_match('/^give [A-Za-z0-9_]{1,16} minecraft:[a-z0-9_]+[\[{ ]/', $line.' ') !== 1 || preg_match('/[\r\n\0]/', $line)) {
            throw new Refused('put_player');
        }
        if (strlen($line) > 500) {
            throw new Refused('put_long');
        }
        if (! $link->line()->on('console')) {
            throw new Refused('put_no_console');
        }
        try {
            $link->line()->ask('command', ['service' => $link->number, 'line' => $line, 'person' => Line::person($user), 'ip' => request()->ip()], 15);
        } catch (Throwable $e) {
            throw new Refused('put_off');
        }

        return 'put_done';
    }
}
