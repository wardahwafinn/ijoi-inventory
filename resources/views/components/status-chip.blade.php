{{-- Pill badge. tone: success | warning | danger | neutral --}}
@props(['tone' => 'neutral'])

<span {{ $attributes->class([
    'inline-flex items-center rounded-full px-[11px] py-1 text-[13px] font-medium whitespace-nowrap',
    'bg-success-bg text-success-fg' => $tone === 'success',
    'bg-warning-bg text-warning-fg' => $tone === 'warning',
    'bg-danger-bg text-danger-fg' => $tone === 'danger',
    'bg-muted text-ink-secondary' => $tone === 'neutral',
]) }}>{{ $slot }}</span>
