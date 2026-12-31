<?php

namespace Paymenter\Extensions\Others\BloxentTools;

/** Asks a Minecraft server what it says in the list of the game. Only servers of the open internet: this shop never knocks inside its own house. */
final class Look
{
    private const float PATIENCE = 4.0;

    /** Lets the tests stand a server beside the shop. */
    public static bool $home = false;

    /** @return array{kind: string, host: string, port: int, ip: string, name: string, players: int, most: int, sample: list<string>, version: string, ms: int, icon: ?string, srv: bool} */
    public static function at(string $typed, string $kind = 'java'): array
    {
        [$host, $port] = self::split($typed, $kind === 'java' ? 25565 : 19132);
        [$to, $on, $srv] = [$host, $port ?? ($kind === 'java' ? 25565 : 19132), false];
        if ($kind === 'java' && $port === null && ! filter_var($host, FILTER_VALIDATE_IP) && ($found = @dns_get_record("_minecraft._tcp.$host", DNS_SRV))) {
            [$to, $on, $srv] = [rtrim((string) $found[0]['target'], '.'), (int) $found[0]['port'], true];
        }
        $ip = self::open($to);
        $said = $kind === 'java' ? self::java($ip, $on, $host) : self::bedrock($ip, $on);

        return $said + ['kind' => $kind, 'host' => $host, 'port' => $on, 'ip' => $ip, 'srv' => $srv];
    }

    /** @return array{string, ?int} */
    private static function split(string $typed, int $usual): array
    {
        $typed = strtolower(trim($typed));
        if (preg_match('/^\[([0-9a-f:.]+)\](?::(\d{1,5}))?$/D', $typed, $is) || preg_match('/^([^:\s\/]+)(?::(\d{1,5}))?$/uD', $typed, $is)) {
            $host = $is[1];
            if (! filter_var($host, FILTER_VALIDATE_IP)) {
                $host = (string) (idn_to_ascii($host, IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46) ?: '');
            }
            $port = isset($is[2]) && $is[2] !== '' ? (int) $is[2] : null;
            if ((filter_var($host, FILTER_VALIDATE_IP) || (preg_match('/^(?=.{4,253}$)([a-z0-9_]([a-z0-9_-]{0,61}[a-z0-9_])?\.)+[a-z0-9-]{2,63}$/D', $host) && ! preg_match('/\.\d+$/D', $host)) || (self::$home && $host === 'localhost')) && ($port === null || ($port >= 1024 && $port <= 65535))) {
                return [$host, $port];
            }
        }
        throw new Refused('look_address');
    }

    /** The address behind a name, and only one that belongs to the open internet. */
    private static function open(string $host): string
    {
        $all = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : (gethostbynamel($host) ?: array_column(@dns_get_record($host, DNS_AAAA) ?: [], 'ipv6'));
        if ($all === []) {
            throw new Refused('look_nobody');
        }
        foreach ($all as $ip) {
            if (self::$home || self::outside($ip)) {
                return $ip;
            }
        }
        throw new Refused('look_address');
    }

    public static function outside(string $ip): bool
    {
        // Addresses of the old kind inside one of the new kind would lead home again.
        $bytes = inet_pton($ip);
        if ($bytes === false) {
            return false;
        }
        if (strlen($bytes) === 16) {
            return (ord($bytes[0]) & 0xE0) === 0x20 && ! str_starts_with($bytes, "\x20\x02") && ! str_starts_with($bytes, "\x20\x01\x00\x00") && ! str_starts_with($bytes, "\x20\x01\x0d\xb8");
        }
        $n = ip2long($ip);

        return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false && ($n & 0xFFC00000) !== 0x64400000 && ($n & 0xFFFE0000) !== 0xC6120000 && ($n >> 28) !== 14 && ($n & 0xFFFFFF00) !== 0xC0000000;
    }

    private static function number(int $n): string
    {
        $out = '';
        $n &= 0xFFFFFFFF;
        do {
            $byte = $n & 0x7F;
            $n >>= 7;
            $out .= chr($n ? $byte | 0x80 : $byte);
        } while ($n);

        return $out;
    }

    /** @return array{name: string, players: int, most: int, sample: list<string>, version: string, ms: int, icon: ?string} */
    private static function java(string $ip, int $port, string $host): array
    {
        $end = microtime(true) + self::PATIENCE;
        $begin = microtime(true);
        $line = @stream_socket_client('tcp://'.(str_contains($ip, ':') ? "[$ip]" : $ip).":$port", $code, $text, self::PATIENCE) ?: throw new Refused('look_silent');
        $ms = (int) round((microtime(true) - $begin) * 1000);
        stream_set_blocking($line, false);
        $read = function (int $many) use ($line, $end): string {
            $out = '';
            while (strlen($out) < $many) {
                $left = $end - microtime(true);
                $r = [$line];
                $w = $x = null;
                if ($left <= 0 || ! @stream_select($r, $w, $x, 0, (int) max(1, min(900000, $left * 1e6))) && microtime(true) >= $end) {
                    throw new Refused('look_silent');
                }
                $piece = (string) fread($line, $many - strlen($out));
                if ($piece === '' && feof($line)) {
                    throw new Refused('look_silent');
                }
                $out .= $piece;
            }

            return $out;
        };
        $length = function () use ($read): int {
            $n = 0;
            for ($i = 0; $i < 5; $i++) {
                $byte = ord($read(1));
                $n |= ($byte & 0x7F) << (7 * $i);
                if (! ($byte & 0x80)) {
                    return $n;
                }
            }
            throw new Refused('look_silent');
        };
        try {
            $name = substr($host, 0, 255);
            $hello = "\x00".self::number(-1).self::number(strlen($name)).$name.pack('n', $port)."\x01";
            fwrite($line, self::number(strlen($hello)).$hello."\x01\x00");
            $length();
            if ($length() !== 0 || ($size = $length()) > 600_000 || $size < 2) {
                throw new Refused('look_silent');
            }
            $said = json_decode($read($size), true);
        } finally {
            fclose($line);
        }
        if (! is_array($said)) {
            throw new Refused('look_silent');
        }
        $icon = $said['favicon'] ?? null;

        return ['name' => mb_substr(self::plain($said['description'] ?? ''), 0, 1000), 'players' => (int) ($said['players']['online'] ?? 0), 'most' => (int) ($said['players']['max'] ?? 0),
            'sample' => array_values(array_slice(array_filter(array_map(fn (mixed $one): string => mb_substr((string) ($one['name'] ?? ''), 0, 60), array_filter((array) ($said['players']['sample'] ?? []), is_array(...)))), 0, 12)),
            'version' => mb_substr((string) preg_replace('/§./u', '', (string) ($said['version']['name'] ?? '')), 0, 60), 'ms' => $ms,
            'icon' => is_string($icon) && strlen($icon) < 200_000 && preg_match('~^data:image/png;base64,[A-Za-z0-9+/=\s]+$~D', $icon) ? preg_replace('/\s+/', '', $icon) : null];
    }

    /** Text in parts becomes one line with the signs of the game, which the page paints. */
    private static function plain(mixed $is, string $before = '', int $deep = 0): string
    {
        if (is_string($is)) {
            return $before.$is;
        }
        if (! is_array($is) || $deep > 20) {
            return '';
        }
        if (array_is_list($is)) {
            return implode('', array_map(fn (mixed $one): string => self::plain($one, $before, $deep + 1), $is));
        }
        $signs = array_flip(['black', 'dark_blue', 'dark_green', 'dark_aqua', 'dark_red', 'dark_purple', 'gold', 'gray', 'dark_gray', 'blue', 'green', 'aqua', 'red', 'light_purple', 'yellow', 'white']);
        $colour = (string) ($is['color'] ?? '');
        $mine = match (true) {
            isset($signs[$colour]) => '§'.dechex($signs[$colour]),
            preg_match('/^#[0-9a-f]{6}$/iD', $colour) === 1 => '§x'.implode('', array_map(fn (string $one): string => "§$one", str_split(strtolower(substr($colour, 1))))),
            default => $before,
        };
        foreach (['bold' => 'l', 'italic' => 'o', 'underlined' => 'n', 'strikethrough' => 'm', 'obfuscated' => 'k'] as $key => $sign) {
            ($is[$key] ?? false) === true && $mine .= "§$sign";
        }

        return ($mine === '' ? '' : "§r$mine").(string) ($is['text'] ?? $is['translate'] ?? '').self::plain($is['extra'] ?? [], $mine, $deep + 1);
    }

    /** @return array{name: string, players: int, most: int, sample: list<string>, version: string, ms: int, icon: null} */
    private static function bedrock(string $ip, int $port): array
    {
        $line = @stream_socket_client('udp://'.(str_contains($ip, ':') ? "[$ip]" : $ip).":$port", $code, $text, 2) ?: throw new Refused('look_silent');
        $magic = hex2bin('00ffff00fefefefefdfdfdfd12345678');
        stream_set_timeout($line, 3);
        $begin = microtime(true);
        fwrite($line, "\x01".pack('J', (int) ($begin * 1000)).$magic.random_bytes(8));
        $said = (string) fread($line, 4096);
        $ms = (int) round((microtime(true) - $begin) * 1000);
        fclose($line);
        if (strlen($said) < 36 || $said[0] !== "\x1c" || substr($said, 17, 16) !== $magic) {
            throw new Refused('look_silent');
        }
        $is = explode(';', mb_scrub(substr($said, 35), 'UTF-8'));

        return ['name' => mb_substr(implode("\n", array_filter([$is[1] ?? '', $is[7] ?? ''])), 0, 1000), 'players' => (int) ($is[4] ?? 0), 'most' => (int) ($is[5] ?? 0), 'sample' => [], 'version' => mb_substr((string) ($is[3] ?? ''), 0, 60), 'ms' => $ms, 'icon' => null];
    }
}
