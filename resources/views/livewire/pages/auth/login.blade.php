<?php

use App\Livewire\Forms\LoginForm;
use Illuminate\Support\Facades\Session;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component
{
    public LoginForm $form;

    /**
     * Handle an incoming authentication request.
     */
    public function login()
    {
        $this->validate();

        $this->form->authenticate();

        Session::regenerate();

        return $this->redirect(route('dashboard', absolute: false));
    }

    /** Demo mode: sign in with one of the shared demo accounts in one click. */
    public function loginAsDemo(string $nrp)
    {
        abort_unless(\App\Support\Demo::enabled() && array_key_exists($nrp, \App\Support\Demo::ACCOUNTS), 404);

        $this->form->nrp = $nrp;
        $this->form->password = \App\Support\Demo::PASSWORD;

        return $this->login();
    }
}; ?>

<div>
    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form wire:submit="login">
        <!-- NRP -->
        <div>
            <x-input-label for="nrp" :value="__('NRP')" />
            <x-text-input wire:model="form.nrp" id="nrp" class="block mt-1 w-full" type="text" name="nrp" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('form.nrp')" class="mt-2" />
        </div>

        <!-- Password -->
        <div class="mt-4">
            <x-input-label for="password" :value="__('Password')" />

            <x-text-input wire:model="form.password" id="password" class="block mt-1 w-full"
                            type="password"
                            name="password"
                            required autocomplete="current-password" />

            <x-input-error :messages="$errors->get('form.password')" class="mt-2" />
        </div>

        <!-- Remember Me -->
        <div class="block mt-4">
            <label for="remember" class="inline-flex items-center">
                <input wire:model="form.remember" id="remember" type="checkbox" class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500" name="remember">
                <span class="ms-2 text-sm text-gray-600">{{ __('Remember me') }}</span>
            </label>
        </div>

        <div class="flex items-center justify-end mt-4">
            @if (Route::has('password.request'))
                <a class="underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500" href="{{ route('password.request') }}" wire:navigate>
                    {{ __('Forgot your password?') }}
                </a>
            @endif

            <x-primary-button class="ms-3">
                {{ __('Log in') }}
            </x-primary-button>
        </div>
    </form>

    @if (\App\Support\Demo::enabled())
        <section class="mt-6 border-t border-gray-200 pt-5" aria-labelledby="demo-heading">
            <h2 id="demo-heading" class="text-sm font-semibold text-gray-900">Coba sebagai pengunjung</h2>
            <p class="mt-1 text-xs text-gray-600">
                Akun demo dipakai bersama. Kata sandi semuanya <span class="font-mono font-semibold text-gray-800">{{ \App\Support\Demo::PASSWORD }}</span>.
            </p>
            <ul class="mt-3 space-y-2">
                @foreach (\App\Support\Demo::ACCOUNTS as $nrp => $account)
                    <li class="flex items-center justify-between gap-3 rounded-lg border border-gray-200 px-3 py-2">
                        <div class="min-w-0">
                            <p class="text-sm font-medium text-gray-900">{{ $account['role'] }} <span class="font-mono text-xs font-normal text-gray-500">NRP {{ $nrp }}</span></p>
                            <p class="text-xs text-gray-600">{{ $account['hint'] }}</p>
                        </div>
                        <button type="button" wire:click="loginAsDemo('{{ $nrp }}')" aria-label="Masuk sebagai {{ $account['role'] }} demo" wire:loading.attr="disabled"
                                class="shrink-0 rounded-md border border-indigo-600 px-3 py-1.5 text-xs font-semibold text-indigo-700 hover:bg-indigo-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 disabled:opacity-50">
                            Masuk
                        </button>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
</div>
