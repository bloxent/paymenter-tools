<?php

namespace Paymenter\Extensions\Others\BloxentTools;

use App\Attributes\ExtensionMeta;
use App\Classes\Extension\Extension;
use App\Helpers\ExtensionHelper;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\View;
use Illuminate\Support\HtmlString;
use Livewire\Livewire;
use Paymenter\Extensions\Others\BloxentTools\Jobs\Fetch;
use Paymenter\Extensions\Others\BloxentTools\Livewire\Tool;
use Paymenter\Extensions\Others\BloxentTools\Livewire\Tools;
use Symfony\Component\HttpFoundation\Response;

#[ExtensionMeta(
    name: 'Tools',
    description: 'Fifteen Minecraft tools as pages of your shop: they bring visitors, and what somebody makes goes to their server with one press.',
    version: '1.0.0',
    author: 'Bloxent by zrzur.com',
    url: 'https://github.com/bloxent/paymenter-tools',
    icon: 'data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjAgMCAxMjggMTI4IiBmaWxsPSJub25lIj48cGF0aCBkPSJNNTggMTNhMTAgMTAgMCAwIDEgMTAgMGwzOCAyMmE2IDYgMCAwIDEgMCAxMEw2OCA2N2ExMCAxMCAwIDAgMS0xMCAwTDIwIDQ1YTYgNiAwIDAgMSAwLTEwWiIgZmlsbD0iIzhGODdFMCIvPjxwYXRoIGQ9Ik0xNCA1MmE0IDQgMCAwIDEgNi0zLjUwMGwzNiAyMWE4IDggMCAwIDEgNCA3djM2YTQgNCAwIDAgMS02IDMuNTAwTDE4IDk1YTggOCAwIDAgMS00LTdaIiBmaWxsPSIjNTc1MTk5Ii8+PHBhdGggZD0iTTExMiA1MmE0IDQgMCAwIDAtNi0zLjUwMGwtMzYgMjFhOCA4IDAgMCAwLTQgN3YzNmE0IDQgMCAwIDAgNiAzLjUwMGwzNi0yMWE4IDggMCAwIDAgNC03WiIgZmlsbD0iIzQwM0I3OCIvPjxwYXRoIGQ9Ik02OSA5OGw1LTE4IDM0LTM0YTggOCAwIDAgMSAxMSAwbDMgM2E4IDggMCAwIDEgMCAxMUw4OCA5NFoiIGZpbGw9IiNGMkFCNjIiLz48cGF0aCBkPSJNNjkgOThsNS0xOCAxNCAxNFoiIGZpbGw9IiNFREVCRkEiLz48L3N2Zz4='
)]
class BloxentTools extends Extension
{
    private const string PATH = 'extensions/Others/BloxentTools/database/migrations';

    public function getConfig($values = []): array
    {
        return [
            ['name' => 'page', 'type' => 'placeholder', 'label' => new HtmlString('Which tools are open, what they recommend and how often they are used stands under <a href="'.e(url('/admin/bloxent-tools')).'" style="text-decoration: underline">Tools</a>.')],
            ['name' => 'menu', 'label' => 'Show the tools in the menu', 'type' => 'checkbox', 'default' => true, 'required' => false],
            ['name' => 'game', 'label' => 'Get pictures and recipes from the maker of the game', 'type' => 'checkbox', 'default' => true, 'required' => false, 'description' => 'Your shop fetches the newest version of Minecraft from Mojang (about 45 MB, looked at once a week) and makes small lists and pictures out of it. Without it the tools for materials, enchantments, recipes and banners stay closed.'],
        ];
    }

    public function boot(): void
    {
        Kit::$set = ['menu' => (bool) ($this->config('menu') ?? true), 'game' => (bool) ($this->config('game') ?? true)];
        View::addNamespace('bxtools', __DIR__.'/resources/views');
        Lang::addNamespace('bxtools', __DIR__.'/lang');
        Livewire::component('bxtools.tools', Tools::class);
        Livewire::component('bxtools.tool', Tool::class);
        Event::listen('permissions', fn (): array => ['admin.bxtools.view' => 'See how often the tools are used', 'admin.bxtools.update' => 'Open and close tools, and say what they recommend']);
        Event::listen('navigation', fn (): array => Kit::$set['menu'] && Kit::open() !== [] ? [['name' => __('bxtools::t.title'), 'url' => route('bxtools.all'), 'icon' => 'ri-tools', 'priority' => 45]] : []);
        // For the map of the site, which Pages keeps for search engines.
        Event::listen('bxpages.map', fn (): array => [route('bxtools.all'), ...array_map(fn (string $one): string => route('bxtools.one', $one), Kit::open())]);

        $kept = ['Cache-Control' => 'public, max-age=31536000, immutable'];
        Route::middleware('throttle:240,1,bxtools-files')->group(function () use ($kept): void {
            Route::get('/bxtools/tools.js', fn (): Response => response()->file(__DIR__.'/resources/tools.js', ['Content-Type' => 'text/javascript; charset=utf-8'] + $kept))->name('bxtools.js');
            Route::get('/bxtools/game/{file}', function (string $file) use ($kept): Response {
                $path = Game::file($file);

                return $path ? response()->file($path, ['Content-Type' => str_ends_with($file, '.png') ? 'image/png' : 'application/json; charset=utf-8'] + $kept) : abort(404);
            })->name('bxtools.game')->where('file', '[a-z-]+\.(png|json)');
        });
        Route::middleware(['web', 'throttle:120,1,bxtools-pages'])->group(function (): void {
            Route::get('/tools', Tools::class)->name('bxtools.all');
            Route::get('/tools/{tool}', Tool::class)->name('bxtools.one')->where('tool', '[a-z]+');
        });

        if (app()->runningInConsole()) {
            Schedule::call(fn () => Kit::$set['game'] && Fetch::dispatch())->name('bxtools-game')->weeklyOn(3, '04:20')->onOneServer();
            Schedule::call(fn () => DB::table('ext_bxtools_days')->where('day', '<', now()->subMonths(25)->toDateString())->delete())->name('bxtools-tidy')->monthlyOn(2, '04:40')->onOneServer();
        }
    }

    public function installed(): void
    {
        ExtensionHelper::runMigrations(self::PATH);
        rescue(fn () => Fetch::dispatch());
    }

    public function upgraded($old = null): void
    {
        ExtensionHelper::runMigrations(self::PATH);
        Game::now() === null && rescue(fn () => Fetch::dispatch());
    }

    public function uninstalled(): void
    {
        ExtensionHelper::rollbackMigrations(self::PATH);
        File::deleteDirectory(Game::home());
        Cache::forget('bxtools-wrong');
        Cache::forget('bxtools-looked');
    }
}
