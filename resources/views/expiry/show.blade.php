@php
    $usedDays = $record->shelfLifeUsedDays();
    $totalDays = $record->shelfLifeDays();
    $days = $record->daysLeft();
    $tone = $record->expiryTone();
    $countdownColor = ['danger' => 'text-danger-fg', 'warning' => 'text-warning-fg', 'success' => 'text-success-fg'][$tone];
    $barColor = ['danger' => 'bg-danger-fg', 'warning' => 'bg-brand', 'success' => 'bg-success-fg'][$tone];
    $inventoryTone = ['active' => 'success', 'used' => 'neutral', 'discarded' => 'danger'][$record->inventory_status] ?? 'neutral';
    $subtitle = 'Batch '.$record->batch_number.($record->ingredient->category ? ' · '.$record->ingredient->category->name : '');
    $deleteAction = route('expiry.destroy', $record);
    $deleteMessage = "You are about to delete batch {$record->batch_number} ({$record->ingredient->name}, {$record->quantityLabel()}). This action cannot be undone.";
    $detailRows = [
        [['Product', $record->ingredient->name], ['Batch number', $record->batch_number]],
        [['Quantity', $record->quantityLabel()], ['Storage location', $record->storage_location]],
        [['Received date', $record->received_date->format('d M Y')], ['Expiry date', $record->expiry_date->format('d M Y')]],
    ];
@endphp

<x-app-layout :title="$record->ingredient->name">
    <x-page-header :title="$record->ingredient->name" :subtitle="$subtitle">
        <x-slot:breadcrumb>
            <a href="{{ route('expiry.index') }}" class="font-medium text-ink-link hover:underline">Expiration Dates</a>
            <span class="text-ink-secondary">/</span>
            <span class="text-ink-secondary">{{ $record->ingredient->name }}</span>
        </x-slot:breadcrumb>
        <x-slot:badge>
            <x-status-chip :tone="$tone">{{ $record->expiryStatusLabel() }}</x-status-chip>
        </x-slot:badge>
        @canany(['update', 'delete'], $record)
            <x-slot:actions>
                @can('update', $record)
                    <a href="{{ route('expiry.edit', $record) }}" class="inline-flex items-center justify-center px-5 py-[11px] bg-white border border-line rounded-lg font-semibold text-[15px] text-ink hover:bg-muted">Edit</a>
                @endcan
                @can('delete', $record)
                    <x-danger-button type="button" x-data x-on:click="$dispatch('confirm-delete', { action: {{ Js::from($deleteAction) }}, message: {{ Js::from($deleteMessage) }} })">Delete</x-danger-button>
                @endcan
            </x-slot:actions>
        @endcanany
    </x-page-header>

    <div class="flex flex-col lg:flex-row gap-5 items-start">
        <!-- Record details -->
        <div class="w-full flex-1 rounded-xl border border-line bg-white px-7 py-[26px] flex flex-col gap-[18px]">
            <h2 class="text-[17px] font-semibold text-ink">Record details</h2>
            @foreach ($detailRows as $row)
                <dl class="grid grid-cols-2 gap-5">
                    @foreach ($row as [$label, $value])
                        <div class="flex flex-col gap-1.5">
                            <dt class="text-[13px] text-ink-secondary">{{ $label }}</dt>
                            <dd class="text-[15px] font-medium text-ink">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
                <hr class="border-line">
            @endforeach
            <dl class="grid grid-cols-2 gap-5">
                <div class="flex flex-col gap-1.5 items-start">
                    <dt class="text-[13px] text-ink-secondary">Inventory status</dt>
                    <dd><x-status-chip :tone="$inventoryTone">{{ $record->inventoryStatusLabel() }}</x-status-chip></dd>
                </div>
                <div class="flex flex-col gap-1.5">
                    <dt class="text-[13px] text-ink-secondary">Notes</dt>
                    <dd class="text-[15px] font-medium text-ink break-words">{{ $record->notes ?: '—' }}</dd>
                </div>
            </dl>
        </div>

        <!-- Expiry status -->
        <div class="w-full lg:w-[340px] shrink-0 rounded-xl border border-line bg-white px-7 py-[26px] flex flex-col gap-[18px]">
            <h2 class="text-[17px] font-semibold text-ink">Expiry status</h2>
            <div class="flex flex-col gap-1">
                <p class="text-[36px] font-bold {{ $countdownColor }}">
                    @if ($days < 0)
                        Expired
                    @elseif ($days === 0)
                        Expires today
                    @else
                        {{ $days }} {{ Str::plural('day', $days) }} left
                    @endif
                </p>
                <p class="text-[15px] text-ink-secondary">
                    {{ $days < 0 ? 'Expired on' : 'Expires on' }} {{ $record->expiry_date->format('d M Y') }}
                </p>
            </div>
            <div class="h-2 w-full rounded bg-line overflow-hidden" role="progressbar" aria-label="Shelf life used"
                 aria-valuemin="0" aria-valuemax="{{ $totalDays }}" aria-valuenow="{{ $usedDays }}">
                <div class="h-2 rounded {{ $barColor }}" style="width: {{ round($usedDays / $totalDays * 100) }}%"></div>
            </div>
            <p class="text-[13px] text-ink-secondary">{{ $usedDays }} of {{ $totalDays }} {{ Str::plural('day', $totalDays) }} of shelf life used</p>
            <hr class="border-line">
            <div class="flex flex-col gap-2 text-sm text-ink-secondary">
                <p>Created by {{ $record->creator?->name ?? 'Unknown' }} · {{ $record->created_at->format('d M Y') }}</p>
                <p>Last updated by {{ $record->updater?->name ?? 'Unknown' }} · {{ $record->updated_at->format('d M Y') }}</p>
            </div>
        </div>
    </div>

    <!-- History (from the audit log) -->
    <div class="rounded-xl border border-line bg-white px-7 py-[26px] flex flex-col gap-4">
        <h2 class="text-[17px] font-semibold text-ink">History</h2>
        @forelse ($record->auditLogs as $log)
            <div class="flex flex-col gap-0.5 text-sm">
                <p class="text-ink"><span class="font-medium">{{ $log->actionLabel() }}</span> by {{ $log->user?->name ?? 'Unknown' }} · {{ $log->created_at->format('d M Y, H:i') }}</p>
                @if ($log->details)
                    <p class="text-ink-secondary break-words">{{ $log->changesLabel() }}</p>
                @endif
            </div>
        @empty
            <p class="text-sm text-ink-secondary">No changes recorded yet.</p>
        @endforelse
    </div>
</x-app-layout>
