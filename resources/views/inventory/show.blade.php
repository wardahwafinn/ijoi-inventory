<x-app-layout title="Inventory Report Details">

    <div class="space-y-6">

        <!-- Page Header -->
        <div class="flex flex-wrap items-start justify-between gap-4">

            <div>
                <h1 class="text-3xl font-bold text-ink">
                    {{ $report->report_name }}
                </h1>

                <p class="mt-1 text-sm text-ink-secondary">
                    Generated {{ $report->created_at->format('d M Y') }}
                    · Date range:
                    {{ $report->date_from ? $report->date_from->format('d M Y') : 'All dates' }}
                    –
                    {{ $report->date_to ? $report->date_to->format('d M Y') : 'All dates' }}
                </p>
            </div>

            <div class="flex items-center gap-3">

                {{-- Back Button --}}
                <a href="{{ route('reports.index') }}"
                    class="inline-flex items-center gap-2 px-5 py-2.5
              bg-gray-100 text-gray-900 border border-gray-200 rounded-lg
              font-medium
              transition-all duration-300 ease-in-out
              hover:bg-black hover:text-white hover:border-black
              hover:shadow-md">

                    <i class="fas fa-arrow-left"></i>
                    Back
                </a>

                {{-- Export CSV Button --}}
                <a href="{{ route('reports.export', $report->id) }}"
                    class="inline-flex items-center gap-2 px-5 py-2.5
              bg-blue-600 text-white border border-blue-600 rounded-lg
              font-medium
              transition-all duration-300 ease-in-out
              hover:bg-white hover:text-black hover:border-black
              hover:shadow-md">

                    <i class="fas fa-download"></i>
                    Export CSV
                </a>

            </div>
        </div>

        <!-- Summary Cards -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">

            <!-- Total Items -->
            <div class="rounded-xl border border-line bg-white p-[18px]">
                <p class="text-sm text-ink-secondary">Total items</p>

                <p class="mt-2 text-2xl font-bold text-ink">
                    {{ $stats['total_items'] }}
                </p>
            </div>

            <!-- Low Stock -->
            <div class="rounded-xl border border-line bg-white p-[18px]">
                <p class="text-sm text-ink-secondary">Low stock</p>

                <p class="mt-2 text-2xl font-bold text-yellow-600">
                    {{ $stats['low_stock'] }}
                </p>
            </div>

            <!-- Out of Stock -->
            <div class="rounded-xl border border-line bg-white p-[18px]">
                <p class="text-sm text-ink-secondary">Out of stock</p>

                <p class="mt-2 text-2xl font-bold text-red-600">
                    {{ $stats['out_of_stock'] }}
                </p>
            </div>

            <!-- Inventory Value -->
            <div class="rounded-xl border border-line bg-white p-[18px]">
                <p class="text-sm text-ink-secondary">Inventory value</p>

                <p class="mt-2 text-2xl font-bold text-green-700">
                    @if ($stats['inventory_value'] !== null)
                    RM {{ number_format($stats['inventory_value'], 2) }}
                    @else
                    N/A
                    @endif
                </p>
            </div>

        </div>


        <!-- Stock Movement and Category Breakdown -->
        <div class="grid grid-cols-1 gap-5 lg:grid-cols-[1.8fr_1fr]">

            <!-- LEFT: Stock Movement Summary
            <div class="rounded-xl border border-line bg-white p-5">

                <h2 class="text-base font-semibold text-ink">
                    Stock movement summary
                </h2>

                <p class="mt-1 text-xs text-ink-secondary">
                    Recorded stock changes during the selected period
                </p>

                <div class="relative mt-5 h-[210px]">

                    <canvas id="stockMovementChart"></canvas>

                </div>

                @if ($stockMovement->isEmpty())
                <p class="mt-2 text-center text-xs text-ink-secondary">
                    No stock movement history available.
                </p>
                @endif

            </div> -->


            <!-- RIGHT: Category Breakdown -->
            <div class="rounded-xl border border-line bg-white p-5">

                <h2 class="text-base font-semibold text-ink">
                    Category breakdown
                </h2>

                <p class="mt-1 text-xs text-ink-secondary">
                    Current items by category
                </p>

                <div class="relative mt-5 h-[210px]">

                    <canvas id="categoryBreakdownChart"></canvas>

                </div>

            </div>

        </div>


        <!-- Inventory Details -->
        <div class="rounded-xl border border-line bg-white p-5">

            <h2 class="text-base font-semibold text-ink">
                Inventory details
            </h2>

            <div class="mt-4 overflow-x-auto">

                <table class="w-full min-w-[750px] text-left">

                    <thead class="border-b border-line">

                        <tr class="h-10 text-xs text-ink-secondary">
                            <th class="font-medium">Product</th>
                            <th class="font-medium">Category</th>
                            <th class="font-medium">Current stock</th>
                            <th class="font-medium">Reorder level</th>
                            <th class="font-medium">Status</th>
                        </tr>

                    </thead>

                    <tbody>

                        @forelse ($inventoryDetails as $item)

                        @php
                        if ($item->quantity <= 0) {
                            $status='Out of stock' ;
                            $statusClass='bg-red-100 text-red-700' ;
                            } elseif ($item->quantity <= $item->reorder_level) {
                                $status = 'Low stock';
                                $statusClass = 'bg-yellow-100 text-yellow-700';
                                } else {
                                $status = 'In stock';
                                $statusClass = 'bg-green-100 text-green-700';
                                }
                                @endphp

                                <tr class="h-[52px] border-b border-line text-xs text-ink">

                                    <td class="font-semibold">
                                        {{ $item->name }}
                                    </td>

                                    <td class="text-ink-secondary">
                                        {{ $item->category_name ?? 'Uncategorized' }}
                                    </td>

                                    <td>
                                        {{ $item->quantity }} {{ $item->unit }}
                                    </td>

                                    <td>
                                        {{ $item->reorder_level }} {{ $item->unit }}
                                    </td>

                                    <td>
                                        <span class="inline-flex rounded-full px-3 py-1.5 text-[10px] font-semibold {{ $statusClass }}">
                                            {{ $status }}
                                        </span>
                                    </td>

                                </tr>

                                @empty

                                <tr>
                                    <td colspan="5"
                                        class="py-10 text-center text-sm text-ink-secondary">
                                        No inventory items found.
                                    </td>
                                </tr>

                                @endforelse

                    </tbody>

                </table>

            </div>

        </div>

    </div>


    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <script>
        document.addEventListener('DOMContentLoaded', function() {

            const categoryLabels = @json($categoryLabels);
            const categoryValues = @json($categoryValues);
            const categoryCanvas = document.getElementById('categoryBreakdownChart');

            new Chart(categoryCanvas, {
                type: 'bar',

                data: {
                    labels: categoryLabels,

                    datasets: [{
                        data: categoryValues,

                        backgroundColor: [
                            '#3769AB',
                            '#21804F',
                            '#F2C200',
                            '#C52B26',
                            '#8B5CF6',
                            '#0891B2',
                            '#64748B'
                        ],

                        borderRadius: 5,
                        barThickness: 7
                    }]
                },

                options: {
                    indexAxis: 'y',
                    maintainAspectRatio: false,
                    responsive: true,

                    plugins: {
                        legend: {
                            display: false
                        }
                    },

                    scales: {
                        x: {
                            beginAtZero: true,

                            ticks: {
                                precision: 0
                            },

                            grid: {
                                display: false
                            }
                        },

                        y: {
                            grid: {
                                display: false
                            }
                        }
                    }
                }
            });

            const stockLabels = @json($stockLabels);
            const stockValues = @json($stockValues);

            const stockCanvas = document.getElementById('stockMovementChart');

            new Chart(stockCanvas, {
                type: 'bar',

                data: {
                    labels: stockLabels,

                    datasets: [{
                        label: 'Stock movement',
                        data: stockValues,

                        backgroundColor: stockLabels.map((month, index) =>
                            index === 5 ? '#F2C200' : '#3769AB'
                        ),

                        borderRadius: 5,
                        barThickness: 35
                    }]
                },

                options: {
                    maintainAspectRatio: false,
                    responsive: true,

                    plugins: {
                        legend: {
                            display: false
                        }
                    },

                    scales: {
                        y: {
                            beginAtZero: true,

                            ticks: {
                                precision: 0
                            },

                            grid: {
                                display: false
                            }
                        },

                        x: {
                            grid: {
                                display: false
                            }
                        }
                    }
                }
            });

        });
    </script>

</x-app-layout>