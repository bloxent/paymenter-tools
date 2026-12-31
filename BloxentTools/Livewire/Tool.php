<?php

namespace Paymenter\Extensions\Others\BloxentTools\Livewire;

use App\Livewire\Component;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Renderless;
use Paymenter\Extensions\Others\BloxentTools\Game;
use Paymenter\Extensions\Others\BloxentTools\Kit;
use Paymenter\Extensions\Others\BloxentTools\Look;
use Paymenter\Extensions\Others\BloxentTools\Person;
use Paymenter\Extensions\Others\BloxentTools\Place;
use Paymenter\Extensions\Others\BloxentTools\Refused;

/** One tool. It works in the browser; only a few questions come here. */
class Tool extends Component
{
    #[Locked]
    public string $name = '';

    public function mount(string $tool): void
    {
        abort_unless(in_array($tool, Kit::open(), true), 404);
        $this->name = $tool;
        Kit::count($tool, 'seen');
    }

    /** @return array{good?: mixed, wrong?: string} */
    private function answer(string $what, int $many, callable $do): array
    {
        try {
            if (! in_array($this->name, Kit::open(), true) || ! RateLimiter::attempt("bxtools-$what:".request()->ip(), $many, fn (): bool => true, 60)) {
                throw new Refused('slow');
            }

            return ['good' => $do()];
        } catch (Refused $e) {
            return ['wrong' => $e->getMessage()];
        }
    }

    #[Renderless]
    public function person(string $typed): array
    {
        return $this->answer('person', 20, fn (): array => Person::find(mb_substr($typed, 0, 60)));
    }

    #[Renderless]
    public function look(string $address, string $kind): array
    {
        // Many people looking at the same server knock there only once.
        return $this->answer('look', 12, fn (): array => Cache::remember('bxtools-look-'.md5(mb_strtolower(trim($address)).$kind), 20, fn (): array => Look::at(mb_substr($address, 0, 260), $kind === 'bedrock' ? 'bedrock' : 'java')));
    }

    #[Renderless]
    public function put(int $service, string $kind, array $data): array
    {
        return $this->answer('put', 20, function () use ($service, $kind, $data): string {
            $user = Auth::user() ?? throw new Refused('put_gone');
            $said = Place::put($user, $service, $kind, $data);
            Kit::count($this->name, 'sent');

            return __("bxtools::t.$said");
        });
    }

    #[Renderless]
    public function used(): void
    {
        RateLimiter::attempt("bxtools-used:$this->name:".request()->ip(), 1, fn () => Kit::count($this->name, 'used'), 600);
    }

    public function render()
    {
        $open = Kit::open();
        $at = (int) array_search($this->name, $open, true);
        $game = Game::now();
        $tongue = strtolower(substr(app()->getLocale(), 0, 2));
        $v = $game ? substr(md5($game['version'].$game['at']), 0, 8) : '';
        $file = fn (string $one): ?string => $game && Game::file($one) ? route('bxtools.game', ['file' => $one, 'v' => $v]) : null;
        $title = __("bxtools::t.name_$this->name");

        return view('bxtools::tool', [
            'game' => $game, 'must' => Kit::ALL[$this->name][2], 'others' => array_slice([...array_slice($open, $at + 1), ...array_slice($open, 0, $at)], 0, 4),
            'set' => [
                'data' => $file('data-'.(isset(Game::TONGUES[$tongue]) ? $tongue : 'en').'.json'), 'items' => $file('items.png'), 'patterns' => $file('patterns.png'), 'font' => $file('font.png'), 'must' => Kit::ALL[$this->name][2],
                'servers' => (object) (in_array($this->name, ['motd', 'icon', 'pack', 'recipe', 'enchant', 'fireworks', 'banner'], true) ? Place::servers(Auth::user()) : []),
                'goods' => $this->name === 'memory' ? Kit::goods() : [],
                'w' => collect(['silent', 'no_picture', 'too_big', 'put_player'])->mapWithKeys(fn (string $k): array => [$k => __("bxtools::t.$k")])->all(),
            ],
        ])->layoutData(['title' => $title, 'description' => __("bxtools::t.about_$this->name")]);
    }
}
