@php($sections = \App\Support\Navigation::for(auth()->user()))

{{-- Mobile: dark overlay behind the open menu --}}
<div x-show="sidebarOpen" x-transition.opacity x-cloak @click="sidebarOpen = false"
     class="fixed inset-0 z-40 bg-gray-900/50 lg:hidden"></div>

<aside
    class="fixed inset-y-0 left-0 z-50 flex w-64 flex-col bg-white border-r border-gray-200 transition-all duration-200 -translate-x-full lg:translate-x-0"
    :class="[sidebarOpen ? '!translate-x-0' : '', collapsed ? 'lg:w-16' : 'lg:w-64']"
    aria-label="Menu utama">

    <div class="flex items-center h-16 px-4 border-b border-gray-100 shrink-0">
        <a href="{{ route('dashboard') }}" class="flex items-center" title="Dashboard">
            <x-application-logo class="h-8 w-auto" x-show="!collapsed || sidebarOpen" />
            {{-- Collapsed: the M mark only --}}
            <img src="{{ asset('images/logo-mark.png') }}" alt="{{ config('app.name') }}" class="h-8 w-8 hidden" :class="{ 'lg:block': collapsed && !sidebarOpen }" x-cloak>
        </a>
        <button type="button" class="ml-auto p-1.5 rounded-md text-gray-500 hover:bg-gray-100 lg:hidden" @click="sidebarOpen = false" aria-label="Tutup menu">
            <x-icon name="close" />
        </button>
    </div>

    <nav class="sidebar-scroll flex-1 overflow-y-auto py-4">
        <a href="{{ route('dashboard') }}" title="Dashboard"
           @class([
               'mx-2 mb-2 flex items-center gap-3 rounded-md px-3 py-2 text-sm font-medium transition-colors',
               'bg-brand-50 text-brand-900' => request()->routeIs('dashboard'),
               'text-gray-600 hover:bg-gray-100 hover:text-gray-900' => !request()->routeIs('dashboard'),
           ])
           @if (request()->routeIs('dashboard')) aria-current="page" @endif>
            <x-icon name="home" />
            <span x-show="!collapsed || sidebarOpen">Dashboard</span>
        </a>

        @foreach ($sections as $section)
            <div class="mt-4">
                <p class="px-5 mb-1 text-xs font-semibold uppercase tracking-wider text-gray-400" x-show="!collapsed || sidebarOpen">{{ $section['title'] }}</p>
                <div class="mx-4 mb-2 border-t border-gray-100 hidden" :class="{ 'lg:block': collapsed && !sidebarOpen }"></div>

                @foreach ($section['items'] as $item)
                    @php($active = \App\Support\Navigation::isActive($item))
                    <a href="{{ route($item['route']) }}" title="{{ $item['label'] }}"
                       @class([
                           'mx-2 flex items-center gap-3 rounded-md px-3 py-2 text-sm font-medium transition-colors',
                           'bg-brand-50 text-brand-900' => $active,
                           'text-gray-600 hover:bg-gray-100 hover:text-gray-900' => !$active,
                       ])
                       @if ($active) aria-current="page" @endif>
                        <x-icon :name="$item['icon']" class="{{ $active ? 'text-brand-700' : 'text-gray-400' }}" />
                        <span class="truncate" x-show="!collapsed || sidebarOpen">{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </div>
        @endforeach
    </nav>

    {{-- Desktop: collapse to icons, e.g. to give the cashier screen more room --}}
    <div class="hidden lg:block border-t border-gray-100 p-2 shrink-0">
        <button type="button" @click="collapsed = !collapsed"
                class="flex w-full items-center gap-3 rounded-md px-3 py-2 text-sm text-gray-500 hover:bg-gray-100 hover:text-gray-900"
                :title="collapsed ? 'Lebarkan menu' : 'Ciutkan menu'">
            <x-icon name="collapse" x-show="!collapsed" />
            <x-icon name="expand" x-show="collapsed" x-cloak />
            <span x-show="!collapsed">Ciutkan menu</span>
        </button>
    </div>
</aside>
