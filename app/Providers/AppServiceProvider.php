<?php

namespace App\Providers;

use App\Livewire\Hooks\FlashMessagesAsToasts;
use Illuminate\Support\ServiceProvider;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Livewire\Livewire;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Show every message flashed during a Livewire action as a toast (see the hook for why).
        // Registered here, not in boot(): Livewire wires up component hooks when it boots,
        // so a hook added later would never run.
        Livewire::componentHook(FlashMessagesAsToasts::class);
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();
        
        // Global Livewire middleware for auth check
        Component::macro('authorize', function ($ability, $arguments = []) {
            abort_unless(auth()->user()->can($ability, $arguments), 403);
        });

        // Re-check route permissions on every Livewire update request, not only on page load.
        Livewire::addPersistentMiddleware([
            PermissionMiddleware::class,
            RoleMiddleware::class,
        ]);

        Gate::define('isAnggota', function ($user) {
            return $user->hasRole('Anggota') || $user->hasRole('Admin');
        });
    }
}