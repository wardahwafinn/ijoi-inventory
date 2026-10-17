{{-- Placeholder for modules that are not built yet. Delete once your module has its own views. --}}
<x-app-layout :title="$title">
    <x-page-header :title="$title" subtitle="This module has not been built yet." />
    <div class="rounded-xl border border-line bg-white p-8 text-[15px] text-ink-secondary">
        Coming soon. Module owner: <span class="font-medium text-ink">{{ $owner }}</span>.
        See <code class="rounded bg-muted px-1.5 py-0.5">README.md</code> for where to add your code.
    </div>
</x-app-layout>
