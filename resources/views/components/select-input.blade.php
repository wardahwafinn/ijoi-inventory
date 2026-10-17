@props(['disabled' => false])

<select @disabled($disabled) {{ $attributes->merge(['class' => 'w-full rounded-lg border-line bg-white px-3.5 py-3 text-[15px] text-ink focus:border-brand focus:ring-brand']) }}>
    {{ $slot }}
</select>
