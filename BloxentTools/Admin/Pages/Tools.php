<?php

namespace Paymenter\Extensions\Others\BloxentTools\Admin\Pages;

use App\Models\Product;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Enums\Width;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Paymenter\Extensions\Others\BloxentTools\Game;
use Paymenter\Extensions\Others\BloxentTools\Jobs\Fetch;
use Paymenter\Extensions\Others\BloxentTools\Kit;
use Paymenter\Extensions\Others\BloxentTools\Place;

/** Which tools are open, what they recommend, how they are used, and the data of the game. */
class Tools extends Page
{
    public const array TABS = ['tools' => 'Tools', 'goods' => 'What they recommend', 'numbers' => 'Numbers', 'game' => 'Data of the game'];

    protected string $view = 'bxtools::admin';

    protected static ?string $slug = 'bloxent-tools';

    protected static ?string $title = 'Tools';

    protected static string|\BackedEnum|null $navigationIcon = 'ri-tools-line';

    protected static string|\UnitEnum|null $navigationGroup = 'Bloxent';

    protected Width|string|null $maxContentWidth = Width::SevenExtraLarge;

    #[Url]
    public string $tab = 'tools';

    #[Url]
    public int $days = 30;

    /** @var array<int|string, mixed> memory by product, as it is typed */
    public array $memory = [];

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->hasPermission('admin.bxtools.view');
    }

    private static function may(): bool
    {
        return (bool) auth()->user()?->hasPermission('admin.bxtools.update');
    }

    public function mount(): void
    {
        $this->memory = array_map(fn (int $mb): string => $mb ? (string) round($mb / 1024, 2) : '0', Kit::memory());
    }

    private function said(string $title): void
    {
        Notification::make()->title($title)->success()->send();
    }

    public function flip(string $name): void
    {
        abort_unless(self::may(), 403);
        $order = Kit::order();
        if (isset($order[$name])) {
            $order[$name] = ! $order[$name];
            Kit::save($order);
        }
    }

    public function move(string $name, int $by): void
    {
        abort_unless(self::may(), 403);
        $order = Kit::order();
        $names = array_keys($order);
        $at = array_search($name, $names, true);
        $to = $at === false ? -1 : $at + ($by <=> 0);
        if ($at === false || ! isset($names[$to])) {
            return;
        }
        [$names[$at], $names[$to]] = [$names[$to], $names[$at]];
        Kit::save(array_replace(array_flip($names), $order));
    }

    public function keep(): void
    {
        abort_unless(self::may(), 403);
        $known = Product::pluck('id')->flip();
        $rows = [];
        foreach ($this->memory as $id => $gb) {
            $gb = is_scalar($gb) ? str_replace(',', '.', trim((string) $gb)) : '';
            if (isset($known[(int) $id]) && ($gb === '' || (is_numeric($gb) && $gb >= 0 && $gb <= 2048))) {
                $rows[(int) $id] = $gb === '' ? null : (int) round((float) $gb * 1024);
            } else {
                Notification::make()->title('Memory is a number of GB, up to 2048.')->danger()->send();

                return;
            }
        }
        DB::transaction(function () use ($rows): void {
            DB::table('ext_bxtools_goods')->delete();
            // Only what differs from the settings of the server is written down, so that a change there still counts.
            $set = Kit::memory();
            foreach ($rows as $id => $mb) {
                if ($mb !== null && $mb !== ($set[$id] ?? 0)) {
                    DB::table('ext_bxtools_goods')->insert(['product_id' => $id, 'memory' => $mb]);
                }
            }
        });
        $this->mount();
        $this->said('Saved');
    }

    public function renew(): void
    {
        abort_unless(self::may(), 403);
        Cache::forget('bxtools-wrong');
        Fetch::dispatch(true);
        $this->said('Asked for. It takes a few minutes.');
    }

    protected function getViewData(): array
    {
        $days = in_array($this->days, [7, 30, 90, 365], true) ? $this->days : 30;
        $out = ['on' => isset(self::TABS[$this->tab]) ? $this->tab : 'tools', 'may' => self::may(), 'span' => $days, 'game' => Game::now()];

        return $out + match ($out['on']) {
            'goods' => ['products' => Product::with('category')->orderBy('category_id')->orderBy('sort')->orderBy('name')->get(['id', 'name', 'category_id', 'hidden'])],
            'numbers' => ['rows' => DB::table('ext_bxtools_days')->where('day', '>', now()->subDays($days)->toDateString())->groupBy('name')->selectRaw('name, sum(seen) seen, sum(used) used, sum(sent) sent')->orderByDesc('seen')->get()->filter(fn ($one): bool => isset(Kit::ALL[$one->name]))],
            'game' => ['wrong' => Cache::get('bxtools-wrong'), 'looked' => Cache::get('bxtools-looked')],
            default => ['order' => Kit::order(), 'bridge' => Place::ready()],
        };
    }
}
