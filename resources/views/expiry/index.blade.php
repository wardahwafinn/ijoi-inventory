@php
    // Soonest expiry is always first (sorted in the controller), so the top rows are what to use next.
    $deleteMessage = fn ($record) => "You are about to delete batch {$record->batch_number} ({$record->ingredient->name}, {$record->quantityLabel()}). This action cannot be undone.";
@endphp

<x-app-layout title="Expiration Dates">
    <x-page-header title="Expiration Dates" subtitle="Watch perishable items and act before they expire.">
        <x-slot:actions>
            @can('viewAuditLog', \App\Models\ExpiryRecord::class)
                <a href="{{ route('expiry.audit-log') }}" class="inline-flex items-center justify-center px-5 py-[11px] bg-white border border-line rounded-lg font-semibold text-[15px] text-ink hover:bg-muted">Audit log</a>
            @endcan
            <a href="{{ route('expiry.create') }}" class="inline-flex items-center justify-center px-5 py-[11px] bg-brand rounded-lg font-semibold text-[15px] text-ink hover:brightness-95">+ Add batch</a>
        </x-slot:actions>
    </x-page-header>

    <!-- Summary cards (one tap filters the list) -->
    <div class="grid grid-cols-2 lg:flex lg:flex-wrap gap-3 sm:gap-[18px]">
        <a href="{{ route('expiry.index') }}" class="lg:flex-1 lg:min-w-[150px]"><x-stat-card class="h-full hover:border-brand" label="Tracked items" :value="$stats['total']" /></a>
        <a href="{{ route('expiry.index', ['status' => 'near_expiry']) }}" class="lg:flex-1 lg:min-w-[150px]" @if ($status === 'near_expiry') aria-current="true" @endif><x-stat-card @class(['h-full hover:border-brand', '!border-brand' => $status === 'near_expiry']) label="Near Expiry (0–{{ \App\Models\ExpiryRecord::NEAR_EXPIRY_DAYS }} days)" :value="$stats['near_expiry']" tone="warning" /></a>
        <a href="{{ route('expiry.index', ['status' => 'expired']) }}" class="lg:flex-1 lg:min-w-[150px]" @if ($status === 'expired') aria-current="true" @endif><x-stat-card @class(['h-full hover:border-brand', '!border-brand' => $status === 'expired']) label="Expired" :value="$stats['expired']" tone="danger" /></a>
        <a href="{{ route('expiry.index', ['status' => 'fresh']) }}" class="lg:flex-1 lg:min-w-[150px]" @if ($status === 'fresh') aria-current="true" @endif><x-stat-card @class(['h-full hover:border-brand', '!border-brand' => $status === 'fresh']) label="Fresh" :value="$stats['fresh']" /></a>
    </div>

    <!-- Table card -->
    <div class="rounded-xl border border-line bg-white overflow-hidden">
        <form method="GET" action="{{ route('expiry.index') }}" class="flex flex-wrap items-center gap-3.5 border-b border-line px-4 sm:px-[22px] py-[15px]">
            <label class="flex items-center gap-2 w-full sm:w-[340px] rounded-lg border border-line bg-muted px-3.5 focus-within:border-brand">
                <img src="{{ asset('images/icons/search.svg') }}" alt="" width="16" height="16" class="size-4 shrink-0">
                <span class="sr-only">Search</span>
                <input type="search" name="q" value="{{ $search }}" placeholder="Search products or batch..."
                       class="w-full border-0 bg-transparent px-0 py-2.5 text-sm text-ink placeholder:text-ink-secondary focus:ring-0">
            </label>
            <label class="sr-only" for="status">Status</label>
            <select id="status" name="status" onchange="this.form.submit()"
                    class="rounded-lg border-line bg-white py-2.5 pl-3.5 pr-9 text-sm text-ink focus:border-brand focus:ring-brand">
                <option value="">All statuses</option>
                @foreach (\App\Models\ExpiryRecord::EXPIRY_STATUSES as $value => $label)
                    <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                @endforeach
            </select>
            @if ($search || $status)
                <a href="{{ route('expiry.index') }}" class="text-sm font-medium text-ink-link hover:underline">Clear</a>
            @endif
        </form>

        <!-- Phone and tablet: one card per batch (used in the kitchen, not at a desk) -->
        <ul class="md:hidden divide-y divide-line">
            @forelse ($records as $record)
                <li class="flex flex-col gap-2 px-4 py-3.5">
                    <div class="flex items-start justify-between gap-3">
                        <a href="{{ route('expiry.show', $record) }}" class="text-[15px] font-semibold text-ink hover:underline">{{ $record->ingredient->name }}</a>
                        <x-status-chip :tone="$record->expiryTone()">{{ $record->expiryStatusLabel() }}</x-status-chip>
                    </div>
                    <p class="text-sm text-ink-secondary">{{ $record->batch_number }} · {{ $record->quantityLabel() }} · {{ $record->storage_location }}</p>
                    <p class="text-sm text-ink">Expires {{ $record->expiry_date->format('d M Y') }} <span class="text-ink-secondary">({{ $record->daysLeftLabel() }})</span></p>
                    <div class="flex items-center gap-5 pt-1 text-sm font-medium">
                        <a href="{{ route('expiry.show', $record) }}" class="py-1 text-ink-link hover:underline">View</a>
                        @can('update', $record)
                            <a href="{{ route('expiry.edit', $record) }}" class="py-1 text-ink-link hover:underline">Edit</a>
                        @endcan
                        @can('delete', $record)
                            <button type="button" class="py-1 text-danger-fg hover:underline" x-data
                                    @click="$dispatch('confirm-delete', { action: {{ Js::from(route('expiry.destroy', $record)) }}, message: {{ Js::from($deleteMessage($record)) }} })">Delete</button>
                        @endcan
                    </div>
                </li>
            @empty
                <li class="px-4 py-10 text-center text-[15px] text-ink-secondary">
                    @if ($search || $status)
                        No records match your search.
                    @else
                        No expiry records yet. <a href="{{ route('expiry.create') }}" class="font-medium text-ink-link hover:underline">Add the first one</a>.
                    @endif
                </li>
            @endforelse
        </ul>

        <!-- Desktop: table -->
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full min-w-[760px] text-left">
                <thead class="bg-muted border-b border-line">
                    <tr class="h-11 text-[13px] text-ink-secondary">
                        <th class="pl-[22px] font-medium">Product</th>
                        <th class="font-medium">Batch</th>
                        <th class="font-medium">Quantity</th>
                        <th class="font-medium">Expiry date</th>
                        <th class="font-medium">Days left</th>
                        <th class="font-medium">Status</th>
                        <th class="font-medium">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($records as $record)
                        <tr class="h-14 border-b border-line text-[15px] text-ink">
                            <td class="pl-[22px] font-medium">{{ $record->ingredient->name }}</td>
                            <td>{{ $record->batch_number }}</td>
                            <td>{{ $record->quantityLabel() }}</td>
                            <td>{{ $record->expiry_date->format('d M Y') }}</td>
                            <td>{{ $record->daysLeftLabel() }}</td>
                            <td><x-status-chip :tone="$record->expiryTone()">{{ $record->expiryStatusLabel() }}</x-status-chip></td>
                            <td>
                                <div class="flex items-center gap-[18px] text-sm font-medium">
                                    <a href="{{ route('expiry.show', $record) }}" class="text-ink-link hover:underline">View</a>
                                    @can('update', $record)
                                        <a href="{{ route('expiry.edit', $record) }}" class="text-ink-link hover:underline">Edit</a>
                                    @endcan
                                    @can('delete', $record)
                                        <button type="button" class="text-danger-fg hover:underline" x-data
                                                @click="$dispatch('confirm-delete', { action: {{ Js::from(route('expiry.destroy', $record)) }}, message: {{ Js::from($deleteMessage($record)) }} })">Delete</button>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-[22px] py-10 text-center text-[15px] text-ink-secondary">
                                @if ($search || $status)
                                    No records match your search.
                                @else
                                    No expiry records yet. <a href="{{ route('expiry.create') }}" class="font-medium text-ink-link hover:underline">Add the first one</a>.
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 px-4 sm:px-[22px] py-4">
            <p class="text-sm text-ink-secondary">Showing {{ $records->count() }} of {{ $records->total() }} records</p>
            @if ($records->hasPages())
                {{ $records->links('pagination::simple-tailwind') }}
            @endif
        </div>
    </div>
</x-app-layout>
