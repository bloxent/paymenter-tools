<?php

namespace Paymenter\Extensions\Others\BloxentTools;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/** A player by name or number, as the maker of the game knows them. */
final class Person
{
    /** @return array{name: string, id: string, bare: string, offline: string, skin: ?string, slim: bool, cape: ?string} */
    public static function find(string $typed): array
    {
        $typed = trim($typed);
        $bare = strtolower(str_replace('-', '', $typed));
        $known = preg_match('/^[0-9a-f]{32}$/D', $bare) === 1;
        if (! $known && preg_match('/^\w{1,16}$/D', $typed) !== 1) {
            throw new Refused('person_name');
        }
        $found = Cache::remember('bxtools-person-'.strtolower($known ? $bare : $typed), 600, function () use ($typed, $bare, $known): array {
            if (! $known) {
                $said = self::get('https://api.minecraftservices.com/minecraft/profile/lookup/name/'.rawurlencode($typed));
                if ($said === []) {
                    return [];
                }
                $bare = (string) ($said['id'] ?? '');
            }
            $all = preg_match('/^[0-9a-f]{32}$/D', $bare) === 1 ? self::get("https://sessionserver.mojang.com/session/minecraft/profile/$bare") : [];
            if ($all === []) {
                return [];
            }
            $skins = json_decode((string) base64_decode((string) (collect($all['properties'] ?? [])->firstWhere('name', 'textures')['value'] ?? '')), true)['textures'] ?? [];

            return ['name' => (string) $all['name'], 'bare' => $bare, 'skin' => self::picture($skins['SKIN']['url'] ?? null), 'slim' => ($skins['SKIN']['metadata']['model'] ?? '') === 'slim', 'cape' => self::picture($skins['CAPE']['url'] ?? null)];
        });
        if ($found === []) {
            // Nobody bought this name. Without the check of the account there is a number for it all the same.
            throw new Refused($known ? 'person_nobody_id' : 'person_nobody', ['name' => $typed, 'id' => $known ? '' : self::offline($typed)]);
        }

        return $found + ['id' => self::dashes($found['bare']), 'offline' => self::offline($found['name'])];
    }

    /** The number a server gives when it does not ask the maker of the game. */
    public static function offline(string $name): string
    {
        $hash = md5('OfflinePlayer:'.$name, true);
        $hash[6] = chr(ord($hash[6]) & 0x0F | 0x30);
        $hash[8] = chr(ord($hash[8]) & 0x3F | 0x80);

        return self::dashes(bin2hex($hash));
    }

    private static function dashes(string $id): string
    {
        return implode('-', [substr($id, 0, 8), substr($id, 8, 4), substr($id, 12, 4), substr($id, 16, 4), substr($id, 20)]);
    }

    /** @return array<string, mixed> empty when there is nobody */
    private static function get(string $url): array
    {
        $said = rescue(fn () => Http::connectTimeout(4)->timeout(8)->withUserAgent('Bloxent')->withOptions(['allow_redirects' => false])->get($url), null, false);

        return match (true) {
            $said === null, $said->status() === 429, $said->serverError() => throw new Refused('person_silent'),
            $said->ok() => (array) $said->json(),
            default => [],
        };
    }

    private static function picture(mixed $url): ?string
    {
        if (! is_string($url) || preg_match('~^https?://textures\.minecraft\.net/texture/([0-9a-f]{32,80})$~D', $url, $is) !== 1) {
            return null;
        }
        $said = rescue(fn () => Http::connectTimeout(4)->timeout(8)->withUserAgent('Bloxent')->withOptions(['allow_redirects' => false])->get("https://textures.minecraft.net/texture/$is[1]"), null, false);
        $bytes = $said?->ok() ? $said->body() : '';

        return strlen($bytes) < 100_000 && str_starts_with($bytes, "\x89PNG") ? 'data:image/png;base64,'.base64_encode($bytes) : null;
    }
}
