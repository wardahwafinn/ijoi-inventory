<button {{ $attributes->merge(['type' => 'button', 'class' => 'inline-flex items-center justify-center px-5 py-[11px] bg-white border border-line rounded-lg font-semibold text-[15px] text-ink hover:bg-muted focus:outline-none focus:ring-2 focus:ring-brand focus:ring-offset-2 disabled:opacity-25 transition']) }}>
    {{ $slot }}
</button>
