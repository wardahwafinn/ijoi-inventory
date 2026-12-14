<x-app-layout title="Stock Levels">
    <x-page-header title="Stock Levels" subtitle="Track ingredient quantities and see what needs reordering.">
        <x-slot:actions>
            <a href="{{ route('stock.create') }}" class="inline-flex items-center justify-center rounded-lg bg-brand px-5 py-[11px] text-[15px] font-semibold text-ink hover:brightness-95">+ Add ingredient</a>
        </x-slot:actions>
    </x-page-header>

    <div class="flex flex-wrap gap-[18px]">
        <a href="{{ route('stock.index') }}" class="min-w-[150px] flex-1"><x-stat-card class="h-full hover:border-brand" label="Ingredients" :value="$counts->total" /></a>
        <a href="{{ route('stock.index', ['status' => 'low']) }}" class="min-w-[150px] flex-1"><x-stat-card class="h-full hover:border-brand" label="Low stock" :value="$counts->low" tone="warning" /></a>
        <a href="{{ route('stock.index', ['status' => 'out']) }}" class="min-w-[150px] flex-1"><x-stat-card class="h-full hover:border-brand" label="Out of stock" :value="$counts->out_of_stock" tone="danger" /></a>
    </div>

    @error('ingredient')
        <p role="alert" class="rounded-lg border border-danger-fg bg-danger-bg px-4 py-3 text-sm text-danger-fg">{{ $message }}</p>
    @enderror

    <div class="overflow-hidden rounded-xl border border-line bg-white">
        <form method="GET" action="{{ route('stock.index') }}" class="flex flex-wrap items-end gap-3 border-b border-line px-5 py-4">
            <div class="flex w-full flex-col gap-1.5 sm:w-64">
                <x-input-label for="q" value="Search ingredients" />
                <x-text-input id="q" type="search" name="q" :value="$search" placeholder="Ingredient name" />
            </div>
            <div class="flex flex-col gap-1.5">
                <x-input-label for="status" value="Stock status" />
                <x-select-input id="status" name="status">
                    <option value="">All statuses</option>
                    <option value="in" @selected($status === 'in')>In stock</option>
                    <option value="low" @selected($status === 'low')>Low stock</option>
                    <option value="out" @selected($status === 'out')>Out of stock</option>
                </x-select-input>
            </div>
            <x-primary-button>Apply filters</x-primary-button>
            @if ($search !== '' || $status !== '')
                <a href="{{ route('stock.index') }}" class="self-center text-sm font-medium text-ink-link hover:underline">Clear</a>
            @endif
        </form>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[720px] text-left text-sm">
                <thead class="border-b border-line bg-muted text-ink-secondary">
                    <tr>
                        <th scope="col" class="px-5 py-3 font-medium">Ingredient</th>
                        <th scope="col" class="px-3 py-3 font-medium">Category</th>
                        <th scope="col" class="px-3 py-3 font-medium">Current quantity</th>
                        <th scope="col" class="px-3 py-3 font-medium">Reorder level</th>
                        <th scope="col" class="px-3 py-3 font-medium">Status</th>
                        <th scope="col" class="px-5 py-3 font-medium">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($ingredients as $ingredient)
                        @php([$label, $tone] = match (true) {
                            $ingredient->quantity <= 0 => ['Out of stock', 'danger'],
                            $ingredient->quantity <= $ingredient->reorder_level => ['Low stock', 'warning'],
                            default => ['In stock', 'success'],
                        })
                        <tr class="border-b border-line">
                            <th scope="row" class="px-5 py-4 font-medium">{{ $ingredient->name }}</th>
                            <td class="px-3 py-4">{{ $ingredient->category?->name ?? 'Uncategorized' }}</td>
                            <td class="whitespace-nowrap px-3 py-4">{{ $ingredient->quantity }} {{ $ingredient->unit }}</td>
                            <td class="whitespace-nowrap px-3 py-4">{{ $ingredient->reorder_level }} {{ $ingredient->unit }}</td>
                            <td class="whitespace-nowrap px-3 py-4"><x-status-chip :tone="$tone">{{ $label }}</x-status-chip></td>
                            <td class="px-5 py-4">
                                <div class="flex gap-3 font-medium">
                                    <a href="{{ route('stock.edit', $ingredient) }}" class="text-ink-link hover:underline">Edit</a>
                                    <button type="button" class="text-danger-fg hover:underline" x-data
                                            @click="$dispatch('confirm-delete', {
                                                action: {{ Js::from(route('stock.destroy', $ingredient)) }},
                                                message: {{ Js::from('Delete '.$ingredient->name.' from stock? This action cannot be undone.') }}
                                            })">Delete</button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-ink-secondary">
                                {{ $search !== '' || $status !== '' ? 'No ingredients match these filters.' : 'No ingredients have been added yet.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($ingredients->hasPages())
            <div class="px-5 py-4">{{ $ingredients->links('pagination::simple-tailwind') }}</div>
        @endif
    </div>
</x-app-layout>
