<?php

namespace App\Livewire;

use App\Support\DashboardData;
use App\Support\MemberOverview;
use App\Support\Navigation;
use Livewire\Component;

class Dashboard extends Component
{
    public function render()
    {
        $user = auth()->user();

        return view('livewire.dashboard', [
            'role' => $user->getRoleNames()->first() ?? '',
            // Same menu as the sidebar (App\Support\Navigation), filtered to what this user may open.
            'sections' => Navigation::for($user),
            'actions' => DashboardData::actions($user),
            'sales' => DashboardData::salesToday($user),
            'shift' => DashboardData::shift($user),
            'overview' => $user->hasRole('Anggota') ? MemberOverview::for($user) : null,
        ]);
    }
}
