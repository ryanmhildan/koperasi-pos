<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @php($pageTitle = \App\Support\Navigation::current()['title'])
    <title>{{ $pageTitle ? $pageTitle . ' · ' : '' }}{{ config('app.name', 'Koperasi POS') }}</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script src="//cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    @livewireStyles
</head>
<body class="font-sans antialiased bg-gray-100"
      x-data="{ sidebarOpen: false, collapsed: localStorage.getItem('sidebarCollapsed') === '1' }"
      x-init="$watch('collapsed', v => localStorage.setItem('sidebarCollapsed', v ? '1' : '0'))"
      @keydown.escape.window="sidebarOpen = false">
    @include('layouts.sidebar')

    <div class="min-h-screen transition-[padding] duration-200 lg:pl-64" :class="collapsed ? 'lg:!pl-16' : ''">
        @include('layouts.navigation')

        <main>
            {{ $slot }}
        </main>
    </div>
    
    @livewireScripts
    {{-- Only for users who may use them; each modal also checks access itself (see boot()). --}}
    @role('Admin')
        <livewire:role-form-modal />
    @endrole
    @canany(['create users', 'edit users'])
        <livewire:user-form-modal />
    @endcanany
    @can('create simpanan')
        <livewire:simpanan-form-modal />
    @endcan
    @canany(['create pinjaman', 'edit pinjaman'])
        <livewire:pinjaman-form-modal />
    @endcanany
    @can('edit pinjaman')
        <livewire:approval-confirmation-modal />
    @endcan
    @can('delete pinjaman')
        <livewire:delete-confirmation-modal />
    @endcan
    @can('edit angsuran')
        <livewire:mark-as-paid-confirmation-modal />
    @endcan
    <script>
        document.addEventListener('livewire:initialized', () => {
            Livewire.on('swal:success', event => {
                Swal.fire({
                    title: event.title,
                    text: event.text,
                    icon: 'success',
                });
            });

            Livewire.on('swal:error', event => {
                Swal.fire({
                    title: event.title,
                    text: event.text,
                    icon: 'error',
                });
            });
        });
    </script>
    @stack('scripts')
</body>
</html>