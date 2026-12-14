@php
    $actionTone = ['created' => 'success', 'updated' => 'warning', 'deleted' => 'danger'];
@endphp

<x-app-layout title="Audit log">
    <x-page-header title="Audit log" subtitle="Every change to an expiry record, with who made it and when.">
        <x-slot:breadcrumb>
            <a href="{{ route('expiry.index') }}" class="font-medium text-ink-link hover:underline">Expiration Dates</a>
            <span class="text-ink-secondary">/</span>
            <span class="text-ink-secondary">Audit log</span>
        </x-slot:breadcrumb>
    </x-page-header>

    <div class="rounded-xl border border-line bg-white overflow-hidden">
        <ul class="divide-y divide-line">
            @forelse ($logs as $log)
                <li class="flex flex-col gap-1.5 px-4 sm:px-[22px] py-3.5 md:flex-row md:items-center md:gap-6">
                    <span class="md:w-[150px] shrink-0 text-sm text-ink-secondary">{{ $log->created_at->format('d M Y, H:i') }}</span>
                    <span class="md:w-[150px] shrink-0 text-[15px] font-medium text-ink">{{ $log->user?->name ?? 'Unknown' }}</span>
                    <span class="md:w-[100px] shrink-0"><x-status-chip :tone="$actionTone[$log->action] ?? 'neutral'">{{ $log->actionLabel() }}</x-status-chip></span>
                    <span class="md:w-[110px] shrink-0 text-[15px] text-ink">
                        @if ($log->record)
                            <a href="{{ route('expiry.show', $log->record) }}" class="font-medium text-ink-link hover:underline">{{ $log->batch_number }}</a>
                        @else
                            {{ $log->batch_number }}
                        @endif
                    </span>
                    <span class="text-sm text-ink-secondary break-words">{{ $log->changesLabel() }}</span>
                </li>
            @empty
                <li class="px-[22px] py-10 text-center text-[15px] text-ink-secondary">No changes recorded yet.</li>
            @endforelse
        </ul>

        <div class="flex flex-wrap items-center justify-between gap-3 px-4 sm:px-[22px] py-4">
            <p class="text-sm text-ink-secondary">Showing {{ $logs->count() }} of {{ $logs->total() }} entries</p>
            @if ($logs->hasPages())
                {{ $logs->links('pagination::simple-tailwind') }}
            @endif
        </div>
    </div>
</x-app-layout>
