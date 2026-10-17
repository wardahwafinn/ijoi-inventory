<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center justify-center px-5 py-[11px] bg-brand rounded-lg font-semibold text-[15px] text-ink hover:brightness-95 focus:outline-none focus:ring-2 focus:ring-brand focus:ring-offset-2 transition']) }}>
    {{ $slot }}
</button>
