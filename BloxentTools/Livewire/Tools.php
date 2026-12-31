<?php

namespace Paymenter\Extensions\Others\BloxentTools\Livewire;

use App\Livewire\Component;
use Paymenter\Extensions\Others\BloxentTools\Game;
use Paymenter\Extensions\Others\BloxentTools\Kit;

/** All tools beside each other. */
class Tools extends Component
{
    public function render()
    {
        return view('bxtools::tools', ['names' => Kit::open(), 'game' => Game::now()])->layoutData(['title' => __('bxtools::t.title'), 'description' => __('bxtools::t.about')]);
    }
}
