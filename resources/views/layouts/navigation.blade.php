{{-- Top bar: menu button (mobile), page title with breadcrumb, and the account menu. --}}
@php($page = \App\Support\Navigation::current())

<header class="sticky top-0 z-30 bg-white/95 backdrop-blur border-b border-gray-200">
    <div class="flex items-center gap-3 h-16 px-4 sm:px-6">
        <button type="button" class="-ml-1 p-2 rounded-md text-gray-600 hover:bg-gray-100 lg:hidden" @click="sidebarOpen = true" aria-label="Buka menu">
            <x-icon name="menu" class="h-6 w-6" />
        </button>

        <div class="min-w-0 flex-1">
            @if (count($page['trail']) > 1)
                <nav class="hidden sm:flex items-center gap-1 text-xs text-gray-500" aria-label="Breadcrumb">
                    <a href="{{ route('dashboard') }}" class="hover:text-gray-700">Dashboard</a>
                    @foreach (array_slice($page['trail'], 0, -1) as [$label, $url])
                        <x-icon name="chevron-right" class="h-3 w-3 text-gray-400" />
                        @if ($url)
                            <a href="{{ $url }}" class="hover:text-gray-700">{{ $label }}</a>
                        @else
                            <span>{{ $label }}</span>
                        @endif
                    @endforeach
                </nav>
            @endif
            <h1 class="truncate text-lg font-semibold text-gray-900 leading-tight">{{ $page['title'] ?? config('app.name') }}</h1>
        </div>

        <x-dropdown align="right" width="48">
            <x-slot name="trigger">
                <button class="flex items-center gap-2 rounded-md px-2 py-1.5 text-sm text-gray-600 hover:bg-gray-100 focus:outline-none">
                    <span class="flex h-8 w-8 items-center justify-center rounded-full bg-brand-900 text-xs font-semibold text-white" aria-hidden="true">
                        {{ \Illuminate\Support\Str::of(Auth::user()->full_name)->explode(' ')->take(2)->map(fn ($w) => mb_substr($w, 0, 1))->implode('') }}
                    </span>
                    <span class="hidden sm:block text-left leading-tight">
                        <span class="block font-medium text-gray-800">{{ Auth::user()->full_name }}</span>
                        <span class="block text-xs text-gray-500">{{ Auth::user()->getRoleNames()->first() }}</span>
                    </span>
                    <x-icon name="chevron-down" class="h-4 w-4 text-gray-400" />
                </button>
            </x-slot>

            <x-slot name="content">
                <x-dropdown-link :href="route('profile')">
                    {{ __('Profile') }}
                </x-dropdown-link>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <x-dropdown-link :href="route('logout')"
                            onclick="event.preventDefault(); this.closest('form').submit();">
                        {{ __('Log Out') }}
                    </x-dropdown-link>
                </form>
            </x-slot>
        </x-dropdown>
    </div>
</header>
