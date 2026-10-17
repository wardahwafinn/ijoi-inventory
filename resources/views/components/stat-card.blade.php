{{-- Summary number card. tone: default | warning | danger --}}
@props(['label', 'value', 'tone' => 'default'])

<div {{ $attributes->class('flex-1 min-w-[150px] rounded-xl border border-line bg-white px-[22px] py-5 flex flex-col gap-1.5') }}>
    <p class="text-sm text-ink-secondary">{{ $label }}</p>
    <p @class([
        'text-[30px] font-bold',
        'text-ink' => $tone === 'default',
        'text-warning-fg' => $tone === 'warning',
        'text-danger-fg' => $tone === 'danger',
    ])>{{ $value }}</p>
</div>
