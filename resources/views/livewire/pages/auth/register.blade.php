<?php

use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component
{
    public string $nrp = '';
    public string $full_name = '';
    public string $email = '';
    public string $phone = '';
    public string $password = '';
    public string $password_confirmation = '';

    protected $validationAttributes = [
        'nrp' => 'NRP',
        'full_name' => 'nama lengkap',
        'phone' => 'No. HP',
    ];

    // Self-registration can be closed (KOPERASI_PENDAFTARAN_TERBUKA=false) when the koperasi
    // registers its members itself; the page and the action then do not exist.
    public function mount(): void
    {
        abort_unless(config('koperasi.pendaftaran_terbuka'), 404);
    }

    /**
     * Handle an incoming registration request.
     */
    public function register(): void
    {
        abort_unless(config('koperasi.pendaftaran_terbuka'), 404);

        $validated = $this->validate([
            'nrp' => ['required', 'string', 'max:50', 'unique:users,nrp', 'unique:users,username'],
            'full_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'string', 'confirmed', Rules\Password::defaults()],
        ]);

        // Self-registration always creates an Anggota; other roles are assigned by an Admin.
        $user = DB::transaction(function () use ($validated) {
            $user = User::create([
                'nrp' => $validated['nrp'],
                'username' => $validated['nrp'],
                'full_name' => $validated['full_name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?: null,
                'password' => Hash::make($validated['password']),
                'join_date' => today(),
                'is_active' => true,
            ]);
            $user->assignRole('Anggota');
            $user->ensureMemberWallets();
            \App\Support\Audit::log('pengguna.daftar_sendiri', 'Mendaftar sendiri sebagai Anggota: ' . $user->full_name . ' (NRP ' . $user->nrp . ')', $user, null, $user->user_id);

            return $user;
        });

        event(new Registered($user));

        Auth::login($user);

        $this->redirect(route('dashboard', absolute: false), navigate: true);
    }
}; ?>

<div>
    <form wire:submit="register">
        <div>
            <x-input-label for="nrp" value="NRP" />
            <x-text-input wire:model="nrp" id="nrp" class="block mt-1 w-full" type="text" name="nrp" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('nrp')" class="mt-2" />
        </div>

        <div class="mt-4">
            <x-input-label for="full_name" value="Nama Lengkap" />
            <x-text-input wire:model="full_name" id="full_name" class="block mt-1 w-full" type="text" name="full_name" required autocomplete="name" />
            <x-input-error :messages="$errors->get('full_name')" class="mt-2" />
        </div>

        <!-- Email Address -->
        <div class="mt-4">
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input wire:model="email" id="email" class="block mt-1 w-full" type="email" name="email" required autocomplete="email" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="mt-4">
            <x-input-label for="phone" value="No. HP" />
            <x-text-input wire:model="phone" id="phone" class="block mt-1 w-full" type="tel" name="phone" autocomplete="tel" />
            <x-input-error :messages="$errors->get('phone')" class="mt-2" />
        </div>

        <!-- Password -->
        <div class="mt-4">
            <x-input-label for="password" :value="__('Password')" />

            <x-text-input wire:model="password" id="password" class="block mt-1 w-full"
                            type="password"
                            name="password"
                            required autocomplete="new-password" />

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Confirm Password -->
        <div class="mt-4">
            <x-input-label for="password_confirmation" :value="__('Confirm Password')" />

            <x-text-input wire:model="password_confirmation" id="password_confirmation" class="block mt-1 w-full"
                            type="password"
                            name="password_confirmation" required autocomplete="new-password" />

            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <div class="flex items-center justify-end mt-4">
            <a class="underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500" href="{{ route('login') }}" wire:navigate>
                {{ __('Already registered?') }}
            </a>

            <x-primary-button class="ms-4">
                {{ __('Register') }}
            </x-primary-button>
        </div>
    </form>
</div>
