<x-app-layout title="Inventory Reports">
    <x-page-header title="Inventory Reports" subtitle="Review stock performance and generate reports from your inventory data.">
        <x-slot:actions>
            <a href="{{ route('reports.create') }}"
                class="inline-flex items-center justify-center px-5 py-[11px] bg-brand rounded-lg font-semibold text-[15px] text-ink hover:brightness-95">
                + Generate report
            </a>
        </x-slot:actions>
    </x-page-header>

    <!-- Summary cards -->
    <div class="flex flex-wrap gap-[18px]">
        <div class="flex-1 min-w-[150px] rounded-xl border border-line bg-white p-[22px]">
            <p class="text-sm text-ink-secondary">Total inventory items</p>
            <p class="text-[28px] font-bold text-ink mt-1">{{ $stats['total_items'] ?? 0 }}</p>
            <p class="text-xs text-ink-secondary mt-1">Across all categories</p>
        </div>

        <div class="flex-1 min-w-[150px] rounded-xl border border-line bg-white p-[22px]">
            <p class="text-sm text-ink-secondary">Low-stock items</p>
            <p class="text-[28px] font-bold mt-1" style="color: #b45309;">{{ $stats['low_stock'] ?? 0 }}</p>
            <p class="text-xs text-ink-secondary mt-1">Require replenishment</p>
        </div>

        <div class="flex-1 min-w-[150px] rounded-xl border border-line bg-white p-[22px]">
            <p class="text-sm text-ink-secondary">Expiring in 7 days</p>
            <p class="text-[28px] font-bold mt-1" style="color: #b92b27;">{{ $stats['expiring_soon'] ?? 0 }}</p>
            <p class="text-xs text-ink-secondary mt-1">Check soon</p>
        </div>

        <div class="flex-1 min-w-[150px] rounded-xl border border-line bg-white p-[22px]">
            <p class="text-sm text-ink-secondary">Inventory value</p>
            <p class="text-[28px] font-bold mt-1" style="color: #1f7a3f;">RM {{ number_format($stats['inventory_value'] ?? 0) }}</p>
            <p class="text-xs text-ink-secondary mt-1">Current stock estimate</p>
        </div>
    </div>

    <!-- Middle row: Stock overview (left) & Report activity (right) -->
    <div class="flex flex-wrap gap-[18px]">
        <!-- Stock overview -->
        <div class="flex-1 min-w-[300px] rounded-xl border border-line bg-white p-[22px] flex flex-col justify-between" style="flex-basis: 55%;">
            <div>
                <h2 class="text-lg font-semibold text-ink">Stock overview</h2>
                <p class="text-sm text-ink-secondary">Items by current stock status</p>
            </div>

            @php
            $bars = [
            ['label' => 'In stock', 'count' => $stockOverview['in_stock'] ?? 0, 'hex' => '#1f7a3f'],
            ['label' => 'Low stock', 'count' => $stockOverview['low_stock'] ?? 0, 'hex' => '#eab308'],
            ['label' => 'Out', 'count' => $stockOverview['out'] ?? 0, 'hex' => '#b92b27'],
            ['label' => 'Other', 'count' => $stockOverview['other'] ?? 0, 'hex' => '#2b6cb0'],
            ];
            $maxCount = max(1, collect($bars)->max('count'));
            @endphp

            <div class="flex items-end justify-between gap-6 px-4 pt-8" style="height: 210px;">
                @foreach ($bars as $bar)
                @php
                $barHeight = $bar['count'] > 0 ? max(16, (int) round(($bar['count'] / $maxCount) * 140)) : 12;
                @endphp
                <div class="flex-1 flex flex-col justify-end">
                    <span class="text-xs font-semibold text-ink" style="margin-bottom: 6px;">{{ $bar['count'] }}</span>
                    <div class="w-full rounded-lg"
                        style="max-width: 68px; height: {{ $barHeight }}px; background-color: {{ $bar['hex'] }};"></div>
                    <span class="text-xs text-ink-secondary" style="margin-top: 8px;">{{ $bar['label'] }}</span>
                </div>
                @endforeach
            </div>
        </div>


        <!-- Report activity -->
        <div class="flex-1 min-w-[280px] rounded-xl border border-line bg-white p-[22px] flex flex-col" style="flex-basis: 38%;">

            <div>
                <h2 class="text-lg font-semibold text-ink">Report activity</h2>
                <p class="text-sm text-ink-secondary">Latest saved reports</p>
            </div>

            @forelse ($recentReports as $report)
            <div class="flex items-center justify-between gap-4 py-3 border-b border-line last:border-b-0">

                <!-- Report name and date -->
                <div class="min-w-0 flex-1">
                    <p class="font-semibold text-ink">
                        {{ $report->report_name }}
                    </p>

                    <p class="mt-1 text-sm text-ink-secondary">
                        @if ($report->created_at->isToday())
                        Today, {{ $report->created_at->format('g:i A') }}
                        @elseif ($report->created_at->isYesterday())
                        Yesterday, {{ $report->created_at->format('g:i A') }}
                        @else
                        {{ $report->created_at->format('d M Y') }}
                        @endif
                    </p>
                </div>

                <!-- Report type badge -->
                <div class="w-[150px] shrink-0">
                    <span class="inline-flex w-full items-center rounded-full bg-blue-100 px-3 py-2 text-xs font-semibold text-blue-700">
                        {{ $reportTypes[$report->report_type] ?? ucwords(str_replace('_', ' ', $report->report_type)) }}
                    </span>
                </div>

            </div>
            @empty
            <p class="py-5 text-center text-sm text-ink-secondary">
                No recent report activity.
            </p>
            @endforelse

        </div>

    </div>

    <!-- Saved reports table card -->
    <div class="rounded-xl border border-line bg-white overflow-hidden">
        <div class="px-[22px] pt-[22px] pb-3">
            <h2 class="text-lg font-semibold text-ink">Saved reports</h2>
            <p class="text-sm text-ink-secondary">View, adjust or remove generated reports</p>
        </div>

        <form method="GET" action="{{ route('reports.index') }}" class="flex flex-wrap items-center gap-3.5 px-[22px] pb-[15px]">
            <label class="flex items-center gap-2 w-full sm:w-[340px] rounded-lg border border-line bg-muted px-3.5 focus-within:border-brand">
                <img src="{{ asset('images/icons/search.svg') }}" alt="" width="16" height="16" class="size-4 shrink-0">
                <span class="sr-only">Search saved reports</span>
                <input type="search" name="q" value="{{ $search ?? '' }}" placeholder="Search saved reports..."
                    class="w-full border-0 bg-transparent px-0 py-2.5 text-sm text-ink placeholder:text-ink-secondary focus:ring-0">
            </label>

            <label class="sr-only" for="type">Report type</label>
            <select id="type" name="type" onchange="this.form.submit()"
                class="rounded-lg border-line bg-white py-2.5 pl-3.5 pr-9 text-sm text-ink focus:border-brand focus:ring-brand">
                <option value="">All report types</option>
                @foreach ($reportTypes as $value => $label)
                <option value="{{ $value }}" @selected(($type ?? '' )===$value)>{{ $label }}</option>
                @endforeach
            </select>

            @if (!empty($search) || !empty($type))
            <a href="{{ route('reports.index') }}" class="text-sm font-medium text-ink-link hover:underline">Clear</a>
            @endif
        </form>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[900px] text-left">
                <thead class="border-b border-line">
                    <tr class="h-11 text-[13px] text-ink-secondary">
                        <th class="pl-[22px] font-medium">Report name</th>
                        <th class="font-medium">Type</th>
                        <th class="font-medium">Date generated</th>
                        <th class="font-medium">Created by</th>
                        <th class="font-medium">Actions</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($reports as $report)
                    <tr class="h-14 border-b border-line text-[15px] text-ink">
                        <td class="pl-[22px] font-semibold">
                            {{ $report->report_name }}
                        </td>

                        <td class="text-ink-secondary">
                            {{ ucwords(str_replace('_', ' ', $report->report_type)) }}
                        </td>

                        <td>
                            {{ $report->created_at->format('d M Y') }}
                        </td>

                        <td>
                            {{ $report->creator->name ?? 'System' }}
                        </td>

                        <td>
                            <div class="flex items-center gap-[18px] text-sm font-medium">
                                <a href="{{ route('reports.show', $report) }}"
                                    class="text-ink-link hover:underline">
                                    View
                                </a>

                                <a href="{{ route('reports.edit', $report) }}"
                                    class="text-ink-link hover:underline">
                                    Edit
                                </a>

                                <button type="button"
                                    class="text-ink-link hover:underline"
                                    x-data
                                    @click="$dispatch('confirm-delete', {
                                    action: {{ Js::from(route('reports.destroy', $report)) }},
                                    message: {{ Js::from("You are about to delete report \"{$report->report_name}\". This action cannot be undone.") }}
                                })">
                                    Delete
                                </button>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5"
                            class="px-[22px] py-10 text-center text-[15px] text-ink-secondary">
                            @if (!empty($search) || !empty($type))
                            No reports match your search.
                            @else
                            No saved reports yet.
                            <a href="{{ route('reports.create') }}"
                                class="font-medium text-ink-link hover:underline">
                                Generate your first report
                            </a>.
                            @endif
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if (method_exists($reports, 'hasPages') && $reports->hasPages())
        <div class="flex flex-wrap items-center justify-between gap-3 px-[22px] py-4">
            <p class="text-sm text-ink-secondary">
                Showing {{ $reports->count() }} of {{ $reports->total() }} reports
            </p>

            {{ $reports->links('pagination::simple-tailwind') }}
        </div>
        @endif

    </div>
</x-app-layout>