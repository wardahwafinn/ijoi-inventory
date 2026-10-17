@php
    // One entry per module. Each friend owns one route group (see routes/web.php).
    $navItems = [
        ['label' => 'Stock Levels', 'route' => 'stock.index', 'active' => 'stock.*'],
        ['label' => 'Supplier Orders', 'route' => 'orders.index', 'active' => 'orders.*'],
        ['label' => 'Expiration Dates', 'route' => 'expiry.index', 'active' => 'expiry.*'],
        ['label' => 'Reports', 'route' => 'reports.index', 'active' => 'reports.*'],
    ];
    $user = Auth::user();
@endphp

<!-- Mobile backdrop -->
<div x-show="sidebarOpen" x-transition.opacity @click="sidebarOpen = false" class="fixed inset-0 z-30 bg-black/40 lg:hidden" style="display: none;"></div>

<aside
    :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
    class="fixed inset-y-0 left-0 z-40 w-[258px] -translate-x-full transition-transform lg:translate-x-0 lg:sticky lg:top-0 lg:h-screen shrink-0 bg-sidebar px-[22px] py-[26px] flex flex-col justify-between"
>
    <div class="flex flex-col gap-7">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-3">
            <span class="size-[38px] rounded-[9px] bg-brand flex items-center justify-center text-lg font-bold text-ink">I</span>
            <span class="text-base font-semibold text-white">Ijoi's Inventory</span>
        </a>

        <nav class="flex flex-col gap-1.5">
            @foreach ($navItems as $item)
                @php($isActive = request()->routeIs($item['active']))
                <a href="{{ route($item['route']) }}"
                   @class([
                       'p-3 rounded-lg text-[15px] transition',
                       'bg-brand font-semibold text-ink' => $isActive,
                       'font-medium text-white hover:bg-white/10' => ! $isActive,
                   ])
                   @if ($isActive) aria-current="page" @endif>
                    {{ $item['label'] }}
                </a>
            @endforeach
        </nav>
    </div>

    <div class="flex items-center justify-between">
        <a href="{{ route('profile.edit') }}" class="flex items-center gap-2.5 min-w-0">
            <span class="size-[38px] shrink-0 rounded-full bg-brand flex items-center justify-center text-base font-semibold text-ink">
                {{ strtoupper(mb_substr($user->name, 0, 1)) }}
            </span>
            <span class="flex flex-col gap-px text-white min-w-0">
                <span class="text-[15px] font-medium truncate">{{ $user->name }}</span>
                <span class="text-xs opacity-70">{{ ucfirst($user->role) }}</span>
            </span>
        </a>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="text-sm text-white hover:underline">Log out</button>
        </form>
    </div>
</aside>
