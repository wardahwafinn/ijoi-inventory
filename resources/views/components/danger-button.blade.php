<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center justify-center px-5 py-[11px] bg-danger-fg rounded-lg font-semibold text-[15px] text-white hover:brightness-110 focus:outline-none focus:ring-2 focus:ring-danger-fg focus:ring-offset-2 transition']) }}>
    {{ $slot }}
</button>
