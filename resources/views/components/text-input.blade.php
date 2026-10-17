@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'w-full rounded-lg border-line bg-white px-3.5 py-3 text-[15px] text-ink placeholder:text-ink-secondary focus:border-brand focus:ring-brand disabled:bg-muted disabled:text-ink-secondary']) }}>
