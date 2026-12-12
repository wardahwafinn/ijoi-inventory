<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory Reports - Ijoi's Inventory</title>

    <script src="https://cdn.tailwindcss.com"></script>

    <style>
        body {
            font-family: Arial, Helvetica, sans-serif;
        }

        .sidebar {
            width: 258px;
            min-width: 258px;
        }

        .main-content {
            background: #f5f5f4;
        }
    </style>
</head>

<body class="bg-stone-100 text-slate-800">

    @php
    // Sample dashboard data
    $totalItems = 86;
    $lowStock = 8;
    $expiringItems = 6;
    $inventoryValue = 8420;

    $stockOverview = [
    ['name' => 'In stock', 'count' => 62, 'color' => '#217c4d'],
    ['name' => 'Low stock', 'count' => 8, 'color' => '#f5c400'],
    ['name' => 'Out', 'count' => 3, 'color' => '#bd2925'],
    ['name' => 'Other', 'count' => 13, 'color' => '#3765a9'],
    ];

    $activities = [
    [
    'name' => 'Weekly stock summary',
    'date' => 'Today, 10:30 AM',
    'type' => 'Stock summary'
    ],
    [
    'name' => 'Expiry watchlist',
    'date' => 'Yesterday, 4:15 PM',
    'type' => 'Expiry report'
    ],
    [
    'name' => 'Monthly inventory overview',
    'date' => '07 Oct 2026',
    'type' => 'Monthly report'
    ],
    ];

    $reports = [
    [
    'name' => 'Weekly stock summary',
    'type' => 'Stock summary',
    'date' => '11 Oct 2026',
    'created_by' => 'Wardah'
    ],
    [
    'name' => 'Expiry watchlist',
    'type' => 'Expiry report',
    'date' => '10 Oct 2026',
    'created_by' => 'Wardah'
    ],
    [
    'name' => 'Monthly inventory overview',
    'type' => 'Inventory overview',
    'date' => '07 Oct 2026',
    'created_by' => 'Wardah'
    ],
    ];
    @endphp

    <div class="flex min-h-screen">

        <!-- SIDEBAR -->
        <aside class="sidebar bg-[#151e2b] text-white flex flex-col justify-between min-h-screen">

            <div>
                <!-- Logo -->
                <div class="flex items-center gap-3 px-[22px] pt-[26px] pb-7">
                    <div class="w-[38px] h-[38px] bg-yellow-400 rounded-xl flex items-center justify-center text-black font-bold text-lg">
                        I
                    </div>

                    <span class="font-semibold text-base">
                        Ijoi's Inventory
                    </span>
                </div>

                <!-- Navigation -->
                <nav class="px-[22px] space-y-1">

                    <a href="#"
                        class="block px-3 py-3 rounded-lg text-[15px] hover:bg-slate-700 transition">
                        Stock Levels
                    </a>

                    <a href="#"
                        class="block px-3 py-3 rounded-lg text-[15px] hover:bg-slate-700 transition">
                        Supplier Orders
                    </a>

                    <a href="#"
                        class="block px-3 py-3 rounded-lg text-[15px] hover:bg-slate-700 transition">
                        Expiration Dates
                    </a>

                    <a href="#"
                        class="block px-3 py-3 rounded-lg bg-yellow-400 text-black font-medium text-[15px]">
                        Reports
                    </a>

                </nav>
            </div>

            <!-- User Profile -->
            <div class="px-[22px] pb-[26px] flex items-center justify-between">

                <div class="flex items-center gap-2.5">
                    <div class="w-[38px] h-[38px] bg-yellow-400 rounded-full flex items-center justify-center text-black font-semibold">
                        F
                    </div>

                    <div>
                        <p class="text-sm font-medium">Farid</p>
                        <p class="text-xs text-gray-400">Manager</p>
                    </div>
                </div>

                <a href="#"
                    class="text-sm text-gray-200 hover:text-yellow-400 transition">
                    Log out
                </a>

            </div>

        </aside>


        <!-- MAIN CONTENT -->
        <main class="main-content flex-1 min-w-0 px-[34px] py-[32px]">

            <!-- PAGE HEADER -->
            <div class="flex justify-between items-start mb-8">

                <div>
                    <h1 class="text-[28px] font-bold tracking-tight text-[#1e293b]">
                        Inventory Reports
                    </h1>

                    <p class="text-[13px] text-slate-500 mt-1">
                        Review stock performance and generate reports from your inventory data.
                    </p>
                </div>

                <button
                    onclick="openGenerateModal()"
                    class="bg-yellow-400 hover:bg-yellow-500 text-black text-xs font-semibold px-4 py-3 rounded-lg transition">
                    + Generate report
                </button>

            </div>


            <!-- SUMMARY CARDS -->
            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-5">

                <!-- Total Items -->
                <div class="bg-white border border-slate-200 rounded-xl p-[17px]">
                    <p class="text-xs text-slate-500 mb-2">
                        Total inventory items
                    </p>

                    <h2 class="text-[26px] leading-none font-bold text-slate-800">
                        {{ $totalItems }}
                    </h2>

                    <p class="text-[10px] text-slate-500 mt-2">
                        Across all categories
                    </p>
                </div>

                <!-- Low Stock -->
                <div class="bg-white border border-slate-200 rounded-xl p-[17px]">
                    <p class="text-xs text-slate-500 mb-2">
                        Low-stock items
                    </p>

                    <h2 class="text-[26px] leading-none font-bold text-[#a66a00]">
                        {{ $lowStock }}
                    </h2>

                    <p class="text-[10px] text-slate-500 mt-2">
                        Require replenishment
                    </p>
                </div>

                <!-- Expiring -->
                <div class="bg-white border border-slate-200 rounded-xl p-[17px]">
                    <p class="text-xs text-slate-500 mb-2">
                        Expiring in 7 days
                    </p>

                    <h2 class="text-[26px] leading-none font-bold text-red-600">
                        {{ $expiringItems }}
                    </h2>

                    <p class="text-[10px] text-slate-500 mt-2">
                        Check soon
                    </p>
                </div>

                <!-- Inventory Value -->
                <div class="bg-white border border-slate-200 rounded-xl p-[17px]">
                    <p class="text-xs text-slate-500 mb-2">
                        Inventory value
                    </p>

                    <h2 class="text-[22px] leading-none font-bold text-green-700">
                        RM {{ number_format($inventoryValue) }}
                    </h2>

                    <p class="text-[10px] text-slate-500 mt-2">
                        Current stock estimate
                    </p>
                </div>

            </div>


            <!-- STOCK OVERVIEW & REPORT ACTIVITY -->
            <div class="grid grid-cols-1 xl:grid-cols-2 gap-5 mb-6">

                <!-- STOCK OVERVIEW -->
                <section class="bg-white border border-slate-200 rounded-xl p-[19px]">

                    <h3 class="text-base font-semibold text-slate-800">
                        Stock overview
                    </h3>

                    <p class="text-[11px] text-slate-500 mt-1">
                        Items by current stock status
                    </p>

                    <!-- Bar Chart -->
                    <!-- <div class="flex items-end gap-8 mt-5 px-4 h-[145px]"> -->
                    <div class="flex items-end justify-between gap-4 mt-5 px-4 h-[145px]">
                        @foreach($stockOverview as $stock)

                        <div class="flex flex-col items-center">

                            <span class="text-xs font-semibold mb-2">
                                {{ $stock['count'] }}
                            </span>

                            <div
                                class="w-[58px] rounded-t-md"
                                style="
                                    height: {{ $stock['count'] * 1.75 }}px;
                                    background-color: {{ $stock['color'] }};
                                ">
                            </div>

                            <span class="text-[10px] text-slate-500 mt-2 whitespace-nowrap">
                                {{ $stock['name'] }}
                            </span>

                        </div>

                        @endforeach

                    </div>

                </section>


                <!-- REPORT ACTIVITY -->
                <section class="bg-white border border-slate-200 rounded-xl p-[19px]">

                    <h3 class="text-base font-semibold text-slate-800">
                        Report activity
                    </h3>

                    <p class="text-[11px] text-slate-500 mt-1 mb-3">
                        Latest saved reports
                    </p>

                    <div>

                        @foreach($activities as $activity)

                        <div class="flex items-center justify-between gap-3 py-3 border-b border-slate-200 last:border-0">

                            <div>
                                <p class="text-xs font-semibold text-slate-800">
                                    {{ $activity['name'] }}
                                </p>

                                <p class="text-[10px] text-slate-500 mt-1">
                                    {{ $activity['date'] }}
                                </p>
                            </div>

                            <span class="bg-blue-100 text-blue-700 rounded-full px-3 py-1.5 text-[10px] font-medium min-w-[120px]">
                                {{ $activity['type'] }}
                            </span>

                        </div>

                        @endforeach

                    </div>

                </section>

            </div>


            <!-- SAVED REPORTS -->
            <section class="bg-white border border-slate-200 rounded-xl p-[19px]">

                <div class="mb-4">
                    <h3 class="text-base font-semibold text-slate-800">
                        Saved reports
                    </h3>

                    <p class="text-[11px] text-slate-500 mt-1">
                        View, adjust or remove generated reports
                    </p>
                </div>


                <!-- SEARCH & FILTER -->
                <div class="flex flex-wrap items-center gap-3 mb-4">

                    <div class="relative w-full sm:w-[260px]">

                        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs">
                            ⌕
                        </span>

                        <input
                            type="text"
                            id="reportSearch"
                            placeholder="Search saved reports..."
                            class="w-full bg-stone-100 border border-slate-200 rounded-md pl-7 pr-3 py-2.5 text-[11px] outline-none focus:ring-1 focus:ring-yellow-400">

                    </div>


                    <select
                        id="reportFilter"
                        class="w-full sm:w-[142px] border border-slate-200 rounded-md px-3 py-2.5 text-[11px] outline-none bg-white focus:ring-1 focus:ring-yellow-400">

                        <option value="all">All report types</option>
                        <option value="Stock summary">Stock summary</option>
                        <option value="Expiry report">Expiry report</option>
                        <option value="Inventory overview">Inventory overview</option>

                    </select>

                </div>


                <!-- REPORT TABLE -->
                <div class="overflow-x-auto">

                    <table class="w-full text-left border-collapse min-w-[750px]">

                        <thead>

                            <tr class="border-b border-slate-200 text-[10px] text-slate-500">

                                <th class="font-medium py-3 pr-3">Report name</th>
                                <th class="font-medium py-3 px-3">Type</th>
                                <th class="font-medium py-3 px-3">Date generated</th>
                                <th class="font-medium py-3 px-3">Created by</th>
                                <th class="font-medium py-3 px-3" colspan="3">Actions</th>

                            </tr>

                        </thead>


                        <tbody id="reportTable">

                            @foreach($reports as $index => $report)

                            <tr
                                class="report-row border-b border-slate-200 last:border-0 hover:bg-stone-50 transition"
                                data-name="{{ strtolower($report['name']) }}"
                                data-type="{{ $report['type'] }}">

                                <td class="py-4 pr-3 text-xs font-semibold text-slate-800">
                                    {{ $report['name'] }}
                                </td>

                                <td class="py-4 px-3 text-[11px] text-slate-500">
                                    {{ $report['type'] }}
                                </td>

                                <td class="py-4 px-3 text-[11px] text-slate-700">
                                    {{ $report['date'] }}
                                </td>

                                <td class="py-4 px-3 text-[11px] text-slate-700">
                                    {{ $report['created_by'] }}
                                </td>

                                <td class="py-4 px-3 text-center">
                                    <button
                                        onclick="viewReport('{{ addslashes($report['name']) }}')"
                                        class="text-xs font-semibold text-yellow-700 hover:text-yellow-900">
                                        View
                                    </button>
                                </td>

                                <td class="py-4 px-3 text-center">
                                    <button
                                        onclick="editReport('{{ addslashes($report['name']) }}')"
                                        class="text-xs font-semibold text-yellow-700 hover:text-yellow-900">
                                        Edit
                                    </button>
                                </td>

                                <td class="py-4 px-3 text-center">
                                    <button
                                        onclick="deleteReport(this)"
                                        class="text-xs font-semibold text-yellow-700 hover:text-red-600">
                                        Delete
                                    </button>
                                </td>

                            </tr>

                            @endforeach

                        </tbody>

                    </table>

                    <p id="noReports" class="hidden text-center text-xs text-slate-500 py-8">
                        No reports found.
                    </p>

                </div>

            </section>

        </main>

    </div>


    <!-- GENERATE REPORT MODAL -->
    <div id="generateModal"
        class="hidden fixed inset-0 bg-black/40 z-50 flex items-center justify-center p-4">

        <div class="bg-white rounded-xl w-full max-w-md p-6 shadow-xl">

            <div class="flex justify-between items-center mb-5">

                <h2 class="text-lg font-semibold">
                    Generate report
                </h2>

                <button onclick="closeGenerateModal()"
                    class="text-slate-400 hover:text-slate-800 text-xl">
                    &times;
                </button>

            </div>

            <form onsubmit="generateReport(event)">

                <label class="block text-xs font-medium mb-2">
                    Report name
                </label>

                <input
                    type="text"
                    id="newReportName"
                    required
                    placeholder="Enter report name"
                    class="w-full border border-slate-200 rounded-lg px-3 py-3 text-sm mb-4 outline-none focus:ring-1 focus:ring-yellow-400">

                <label class="block text-xs font-medium mb-2">
                    Report type
                </label>

                <select
                    id="newReportType"
                    required
                    class="w-full border border-slate-200 rounded-lg px-3 py-3 text-sm mb-6 outline-none">

                    <option value="Stock summary">Stock summary</option>
                    <option value="Expiry report">Expiry report</option>
                    <option value="Inventory overview">Inventory overview</option>

                </select>

                <div class="flex justify-end gap-3">

                    <button type="button"
                        onclick="closeGenerateModal()"
                        class="px-4 py-2.5 text-xs border border-slate-200 rounded-lg">
                        Cancel
                    </button>

                    <button type="submit"
                        class="px-4 py-2.5 text-xs bg-yellow-400 hover:bg-yellow-500 rounded-lg font-semibold">
                        Generate
                    </button>

                </div>

            </form>

        </div>

    </div>


    <!-- JAVASCRIPT -->
    <script>
        // Search reports
        function filterReports() {

            const search = document.getElementById('reportSearch').value.toLowerCase();
            const filter = document.getElementById('reportFilter').value;

            const rows = document.querySelectorAll('.report-row');

            let visibleCount = 0;

            rows.forEach(row => {

                const name = row.dataset.name;
                const type = row.dataset.type;

                const matchesSearch = name.includes(search);
                const matchesType = filter === 'all' || type === filter;

                if (matchesSearch && matchesType) {
                    row.classList.remove('hidden');
                    visibleCount++;
                } else {
                    row.classList.add('hidden');
                }

            });

            document.getElementById('noReports')
                .classList.toggle('hidden', visibleCount !== 0);

        }

        document.getElementById('reportSearch')
            .addEventListener('input', filterReports);

        document.getElementById('reportFilter')
            .addEventListener('change', filterReports);


        // Generate report modal
        function openGenerateModal() {
            document.getElementById('generateModal').classList.remove('hidden');
        }

        function closeGenerateModal() {
            document.getElementById('generateModal').classList.add('hidden');
        }


        // Sample generate report
        function generateReport(event) {

            event.preventDefault();

            const name = document.getElementById('newReportName').value;
            const type = document.getElementById('newReportType').value;

            const table = document.getElementById('reportTable');

            const row = document.createElement('tr');

            row.className = 'report-row border-b border-slate-200 hover:bg-stone-50';
            row.dataset.name = name.toLowerCase();
            row.dataset.type = type;

            const safeName = name.replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');

            const safeType = type.replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;');

            row.innerHTML = `
            <td class="py-4 pr-3 text-xs font-semibold">${safeName}</td>
            <td class="py-4 px-3 text-[11px] text-slate-500">${safeType}</td>
            <td class="py-4 px-3 text-[11px]">${new Date().toLocaleDateString('en-GB', {
                day: '2-digit', month: 'short', year: 'numeric'
            })}</td>
            <td class="py-4 px-3 text-[11px]">Farid</td>
            <td class="py-4 px-3 text-center">
                <button onclick="viewReport('${safeName}')" class="text-xs font-semibold text-yellow-700">View</button>
            </td>
            <td class="py-4 px-3 text-center">
                <button onclick="editReport('${safeName}')" class="text-xs font-semibold text-yellow-700">Edit</button>
            </td>
            <td class="py-4 px-3 text-center">
                <button onclick="deleteReport(this)" class="text-xs font-semibold text-yellow-700">Delete</button>
            </td>
        `;

            table.prepend(row);

            document.getElementById('newReportName').value = '';

            closeGenerateModal();
            filterReports();

            alert('Report added to the table. Connect this action to Laravel to save it permanently.');
        }


        // View report
        function viewReport(name) {
            alert('Viewing report: ' + name);
        }


        // Edit report
        function editReport(name) {
            alert('Editing report: ' + name);
        }


        // Delete report
        function deleteReport(button) {

            if (confirm('Are you sure you want to delete this report?')) {

                button.closest('tr').remove();

                filterReports();

            }

        }
    </script>

</body>

</html>