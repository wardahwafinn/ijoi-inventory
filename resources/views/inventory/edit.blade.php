<x-app-layout title="Edit Inventory Report">

    {{-- PAGE HEADER --}}
    <x-page-header
        title="Edit Inventory Report"
        subtitle="Update your report configuration and inventory filters.">
        <x-slot:actions>
            <a href="{{ route('reports.index') }}"
                class="inline-flex items-center justify-center rounded-lg bg-brand px-5 py-[11px] text-[13px] font-semibold text-ink hover:brightness-95">
                Back to reports
            </a>
        </x-slot:actions>
    </x-page-header>

    {{-- MAIN CONTENT --}}
    <div class="grid grid-cols-1 gap-6 xl:grid-cols-[1.8fr_1fr]">

        {{-- LEFT: REPORT CONFIGURATION --}}
        <section class="flex flex-col rounded-xl border border-line bg-white p-5">

            <div>
                <h2 class="text-base font-semibold text-ink">
                    Report configuration
                </h2>

                <p class="mt-1 text-[11px] text-ink-secondary">
                    Update the information and filters for this report.
                </p>
            </div>

            {{-- REPORT FORM --}}
            <form action="{{ route('reports.update', $report->id) }}" method="POST">
                @csrf
                @method('PUT')

                {{-- REPORT NAME --}}
                <div class="mb-4">
                    <label for="report_name"
                        class="mb-2 block text-xs font-medium text-ink-secondary">
                        Report name
                    </label>

                    <input
                        type="text"
                        id="report_name"
                        name="report_name"
                        value="{{ old('report_name', $report->report_name) }}"
                        placeholder="e.g. Weekly stock summary"
                        required
                        class="w-full rounded-lg border border-line bg-white px-3 py-3 text-xs text-ink placeholder:text-ink-secondary focus:border-brand focus:ring-brand">

                    @error('report_name')
                    <p class="mt-1 text-xs text-danger-fg">{{ $message }}</p>
                    @enderror
                </div>

                {{-- REPORT TYPE + INVENTORY CATEGORY --}}
                <div class="mb-4 grid grid-cols-1 gap-5 sm:grid-cols-2">

                    {{-- REPORT TYPE --}}
                    <div>
                        <label for="report_type"
                            class="mb-2 block text-xs font-medium text-ink-secondary">
                            Report type
                        </label>

                        <select
                            id="report_type"
                            name="report_type"
                            required
                            class="w-full rounded-lg border border-line bg-white px-3 py-3 text-xs text-ink focus:border-brand focus:ring-brand">

                            <option value="inventory_overview"
                                @selected(old('report_type', $report->report_type) === 'inventory_overview')>
                                Inventory overview
                            </option>

                            <option value="stock_summary"
                                @selected(old('report_type', $report->report_type) === 'stock_summary')>
                                Stock summary
                            </option>

                            <option value="low_stock"
                                @selected(old('report_type', $report->report_type) === 'low_stock')>
                                Low-stock report
                            </option>

                            <option value="expiry_report"
                                @selected(old('report_type', $report->report_type) === 'expiry_report')>
                                Expiry report
                            </option>

                        </select>

                        @error('report_type')
                        <p class="mt-1 text-xs text-danger-fg">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- INVENTORY CATEGORY --}}
                    <div>
                        <label for="category_id"
                            class="mb-2 block text-xs font-medium text-ink-secondary">
                            Inventory category
                        </label>

                        <select
                            id="category_id"
                            name="category_id"
                            class="w-full rounded-lg border border-line bg-white px-3 py-3 text-xs text-ink focus:border-brand focus:ring-brand">

                            <option value="">All categories</option>

                            @foreach ($categories ?? [] as $category)
                            <option value="{{ $category->id }}"
                                @selected((string) old('category_id', $report->category_id) === (string) $category->id)>
                                {{ $category->name }}
                            </option>
                            @endforeach

                        </select>

                        @error('category_id')
                        <p class="mt-1 text-xs text-danger-fg">{{ $message }}</p>
                        @enderror
                    </div>

                </div>

                {{-- DATE RANGE --}}
                <div class="mb-4">

                    <label class="mb-2 block text-xs font-medium text-ink-secondary">
                        Date range
                    </label>

                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">

                        <div>
                            <input
                                type="date"
                                id="date_from"
                                name="date_from"
                                value="{{ old('date_from', $report->date_from?->format('Y-m-d')) }}"
                                required
                                class="w-full rounded-lg border border-line bg-white px-3 py-3 text-xs text-ink focus:border-brand focus:ring-brand">

                            @error('date_from')
                            <p class="mt-1 text-xs text-danger-fg">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <input
                                type="date"
                                id="date_to"
                                name="date_to"
                                value="{{ old('date_to', $report->date_to?->format('Y-m-d')) }}"
                                required
                                class="w-full rounded-lg border border-line bg-white px-3 py-3 text-xs text-ink focus:border-brand focus:ring-brand">

                            @error('date_to')
                            <p class="mt-1 text-xs text-danger-fg">{{ $message }}</p>
                            @enderror
                        </div>

                    </div>
                </div>

                {{-- INCLUDE IN REPORT --}}
                <div class="mb-6">

                    <p class="mb-3 text-xs font-medium text-ink-secondary">
                        Include in report
                    </p>

                    <div class="space-y-3">

                        <label class="flex cursor-pointer items-center gap-3">
                            <input
                                type="checkbox"
                                name="include_current_stock"
                                value="1"
                                @checked(old('include_current_stock', $report->include_current_stock))
                            class="size-4 rounded border-line text-brand focus:ring-brand">

                            <span class="text-xs text-ink">
                                Current stock levels
                            </span>
                        </label>

                        <label class="flex cursor-pointer items-center gap-3">
                            <input
                                type="checkbox"
                                name="include_low_stock"
                                value="1"
                                @checked(old('include_low_stock', $report->include_low_stock))
                            class="size-4 rounded border-line text-brand focus:ring-brand">

                            <span class="text-xs text-ink">
                                Low-stock items
                            </span>
                        </label>

                        <label class="flex cursor-pointer items-center gap-3">
                            <input
                                type="checkbox"
                                name="include_expiry"
                                value="1"
                                @checked(old('include_expiry', $report->include_expiry))
                            class="size-4 rounded border-line text-brand focus:ring-brand">

                            <span class="text-xs text-ink">
                                Expiring / expired products
                            </span>
                        </label>

                        <label class="flex cursor-pointer items-center gap-3">
                            <input
                                type="checkbox"
                                name="include_supplier_orders"
                                value="1"
                                @checked(old('include_supplier_orders', $report->include_supplier_orders))
                            class="size-4 rounded border-line text-brand focus:ring-brand">

                            <span class="text-xs text-ink">
                                Supplier order summary
                            </span>
                        </label>

                    </div>

                </div>

                {{-- FORM BUTTONS --}}
                <div class="mt-auto flex flex-wrap items-center gap-3 pt-8">

                    <button
                        type="submit"
                        class="inline-flex items-center justify-center rounded-lg bg-brand px-6 py-3 text-xs font-semibold text-ink hover:brightness-95">
                        Save Changes
                    </button>

                    <a
                        href="{{ route('reports.show', $report->id) }}"
                        class="inline-flex items-center justify-center rounded-lg border border-line bg-white px-6 py-3 text-xs font-semibold text-ink hover:bg-muted">
                        Cancel
                    </a>

                </div>

            </form>

        </section>

        {{-- RIGHT COLUMN --}}
        <div class="flex flex-col gap-5">

            {{-- REPORT PREVIEW --}}
            <section class="rounded-xl border border-line bg-white p-5">

                <h2 class="text-base font-semibold text-ink">
                    Report preview
                </h2>

                <p class="mt-3 text-[11px] text-ink-secondary">
                    Your report will include:
                </p>

                <div class="mt-5 space-y-6">

                    <div class="flex items-center gap-8">
                        <span class="text-xl font-bold text-ink">
                            {{ $stats['total'] ?? 86 }}
                        </span>

                        <span class="text-xs text-ink">
                            Inventory items
                        </span>
                    </div>

                    <div class="flex items-center gap-8">
                        <span class="text-xl font-bold text-amber-700">
                            {{ $stats['low_stock'] ?? 8 }}
                        </span>

                        <span class="text-xs text-ink">
                            Low-stock items
                        </span>
                    </div>

                    <div class="flex items-center gap-8">
                        <span class="text-xl font-bold text-red-700">
                            {{ $stats['expiring'] ?? 6 }}
                        </span>

                        <span class="text-xs text-ink">
                            Expiring soon
                        </span>
                    </div>

                </div>

            </section>

            {{-- HELPFUL TIP --}}
            <section class="rounded-xl border border-line bg-white p-5">

                <h3 class="text-xs font-semibold text-ink">
                    Helpful tip
                </h3>

                <p class="mt-3 text-[11px] leading-relaxed text-ink-secondary">
                    Review your report filters before saving changes to ensure
                    the report contains the correct inventory information.
                </p>

            </section>

        </div>

    </div>

</x-app-layout>