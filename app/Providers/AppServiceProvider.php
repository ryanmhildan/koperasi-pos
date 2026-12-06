<?php

namespace App\Providers;

use App\Livewire\Hooks\FlashMessagesAsToasts;
use App\Support\Audit;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Blade;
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
        // The app is styled with Tailwind; Laravel's default pagination views use it too.
        // (Bootstrap markup rendered the page links unstyled.)

        // One money format everywhere: "Rp 1.250.000" (whole rupiah, Indonesian separators).
        // @rupiahSigned shows direction for wallet movements: "+ Rp 50.000" / "− Rp 20.000".
        Blade::directive('rupiah', fn ($expression) =>
            "<?php echo 'Rp ' . number_format((float) ($expression), 0, ',', '.'); ?>");
        Blade::directive('rupiahSigned', fn ($expression) =>
            "<?php \$__v = (float) ($expression); echo (\$__v < 0 ? '− ' : '+ ') . 'Rp ' . number_format(abs(\$__v), 0, ',', '.'); ?>");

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

        // Sign-ins in the audit log: who, when, from where; failed attempts name the NRP tried.
        Event::listen(Login::class, fn (Login $e) => Audit::log('auth.masuk', 'Masuk ke aplikasi', null, null, $e->user->getAuthIdentifier()));
        // Not for an account that was just deleted (its deletion is already in the log).
        Event::listen(Logout::class, fn (Logout $e) => $e->user && $e->user->exists && \App\Models\User::whereKey($e->user->getAuthIdentifier())->exists()
            && Audit::log('auth.keluar', 'Keluar dari aplikasi', null, null, $e->user->getAuthIdentifier()));
        Event::listen(Failed::class, fn (Failed $e) => Audit::log('auth.gagal', 'Gagal masuk dengan NRP ' . mb_substr((string) ($e->credentials['nrp'] ?? '-'), 0, 50), null, null, $e->user?->getAuthIdentifier()));
    }
}