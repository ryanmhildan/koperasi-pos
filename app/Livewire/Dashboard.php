<?php

namespace App\Livewire;

use App\Support\Navigation;
use Livewire\Component;

class Dashboard extends Component
{
    public function render()
    {
        return view('livewire.dashboard', [
            'role' => auth()->user()->getRoleNames()->first() ?? '',
            // Same menu as the sidebar (App\Support\Navigation), filtered to what this user may open.
            'sections' => Navigation::for(auth()->user()),
        ]);
    }
}
