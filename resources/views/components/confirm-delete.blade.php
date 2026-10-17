{{--
    One delete dialog for the whole app. Open it from any button with:
    <button type="button" x-data @click="$dispatch('confirm-delete', { action: '{{ route(...) }}', message: '...' })">Delete</button>
--}}
<div
    x-data="{ open: false, action: '', title: 'Delete this record?', message: '', confirmLabel: 'Delete record' }"
    @confirm-delete.window="open = true; action = $event.detail.action; message = $event.detail.message ?? ''; title = $event.detail.title ?? 'Delete this record?'; confirmLabel = $event.detail.confirmLabel ?? 'Delete record'"
    @keydown.escape.window="open = false"
    x-show="open"
    class="fixed inset-0 z-50 flex items-center justify-center p-4"
    style="display: none;"
>
    <div x-show="open" x-transition.opacity class="absolute inset-0 bg-black/70" @click="open = false"></div>

    <div x-show="open" x-transition role="dialog" aria-modal="true" aria-labelledby="confirm-delete-title"
         class="relative w-full max-w-[460px] rounded-[14px] bg-white p-7 flex flex-col gap-4 shadow-[0_16px_40px_rgba(0,0,0,0.18)]">
        <img src="{{ asset('images/icons/delete.svg') }}" alt="" width="44" height="44" class="size-11">
        <h2 id="confirm-delete-title" class="text-xl font-bold text-ink" x-text="title"></h2>
        <p class="text-[15px] text-ink-secondary" x-text="message"></p>
        <form method="POST" :action="action" class="flex justify-end gap-3 pt-2">
            @csrf
            @method('DELETE')
            <x-secondary-button @click="open = false">Cancel</x-secondary-button>
            <x-danger-button x-text="confirmLabel">Delete record</x-danger-button>
        </form>
    </div>
</div>
