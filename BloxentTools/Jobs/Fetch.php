<?php

namespace Paymenter\Extensions\Others\BloxentTools\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Paymenter\Extensions\Others\BloxentTools\Game;
use Throwable;

/** Gets the newest version of the game and makes the pictures and lists out of it. */
class Fetch implements ShouldQueue
{
    use Queueable;

    public int $timeout = 900;

    public int $tries = 2;

    public int $backoff = 120;

    public function __construct(public bool $again = false) {}

    public function handle(): void
    {
        Game::fetch($this->again);
        Cache::forget('bxtools-wrong');
        Cache::forever('bxtools-looked', now()->toIso8601String());
    }

    public function failed(?Throwable $e): void
    {
        Cache::forever('bxtools-wrong', mb_substr((string) $e?->getMessage(), 0, 300));
    }
}
