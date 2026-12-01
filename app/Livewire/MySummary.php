<?php

namespace App\Livewire;

use App\Support\MemberOverview;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class MySummary extends Component
{
    protected $listeners = ['loanApproved' => '$refresh'];

    public function render()
    {
        return view('livewire.my-summary', [
            'overview' => MemberOverview::for(Auth::user()),
        ]);
    }
}
