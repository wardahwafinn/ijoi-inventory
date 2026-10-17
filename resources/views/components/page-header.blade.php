{{-- Page title + subtitle, with optional actions on the right ($actions slot) and breadcrumb above. --}}
@props(['title', 'subtitle' => null, 'breadcrumb' => null])

@if ($breadcrumb)
    <nav class="flex gap-2 text-sm" aria-label="Breadcrumb">{{ $breadcrumb }}</nav>
@endif

<div class="flex flex-wrap items-start justify-between gap-4">
    <div class="flex flex-col gap-1.5">
        <div class="flex flex-wrap items-center gap-3">
            <h1 class="text-[28px] font-bold text-ink">{{ $title }}</h1>
            {{ $badge ?? '' }}
        </div>
        @if ($subtitle)
            <p class="text-[15px] text-ink-secondary">{{ $subtitle }}</p>
        @endif
    </div>
    @isset($actions)
        <div class="flex gap-3">{{ $actions }}</div>
    @endisset
</div>
