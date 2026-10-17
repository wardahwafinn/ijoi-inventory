{{-- Shows session('success') as a toast. In a controller: return redirect()->...->with('success', 'Record added successfully'); --}}
@if (session('success'))
    <div
        x-data="{ show: true }"
        x-init="setTimeout(() => show = false, 4000)"
        x-show="show"
        x-transition.opacity.duration.300ms
        role="status"
        class="fixed bottom-6 right-6 z-50 flex items-center gap-2.5 rounded-[10px] border border-success-fg bg-white px-[18px] py-3.5 shadow-[0_8px_12px_rgba(0,0,0,0.12)]"
    >
        <img src="{{ asset('images/icons/check.svg') }}" alt="" width="20" height="20" class="size-5 shrink-0">
        <p class="text-[15px] font-medium text-ink">{{ session('success') }}</p>
    </div>
@endif
