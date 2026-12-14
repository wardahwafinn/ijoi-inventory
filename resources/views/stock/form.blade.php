@php
    $editing = $ingredient->exists;
    $title = $editing ? 'Edit ingredient' : 'Add ingredient';
@endphp

<x-app-layout :title="$title">
    <x-page-header :title="$title">
        <x-slot:breadcrumb>
            <a href="{{ route('stock.index') }}" class="text-ink-link hover:underline">Stock Levels</a>
        </x-slot:breadcrumb>
    </x-page-header>

    <form method="POST" action="{{ $editing ? route('stock.update', $ingredient) : route('stock.store') }}"
          class="flex w-full max-w-[780px] flex-col gap-5 rounded-xl border border-line bg-white p-6">
        @csrf
        @if ($editing)
            @method('PUT')
        @endif

        <div class="grid gap-5 sm:grid-cols-2">
            <div class="flex flex-col gap-1.5">
                <x-input-label for="name" value="Ingredient name" />
                <x-text-input id="name" name="name" :value="old('name', $ingredient->name)" maxlength="255" required />
                <x-input-error :messages="$errors->get('name')" />
            </div>

            <div class="flex flex-col gap-1.5">
                <x-input-label for="category_id" value="Category" />
                <x-select-input id="category_id" name="category_id">
                    <option value="">Uncategorized</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) old('category_id', $ingredient->category_id) === (string) $category->id)>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </x-select-input>
                <x-input-error :messages="$errors->get('category_id')" />
            </div>

            <div class="flex flex-col gap-1.5">
                <x-input-label for="quantity" value="Current quantity" />
                <x-text-input id="quantity" name="quantity" type="number" min="0" max="99999999.99" step="0.01"
                              :value="old('quantity', $ingredient->quantity)" required />
                <x-input-error :messages="$errors->get('quantity')" />
            </div>

            <div class="flex flex-col gap-1.5">
                <x-input-label for="unit" value="Unit" />
                <x-text-input id="unit" name="unit" :value="old('unit', $ingredient->unit)"
                              maxlength="20" placeholder="e.g. kg, L, pcs" required />
                <x-input-error :messages="$errors->get('unit')" />
            </div>

            <div class="flex flex-col gap-1.5">
                <x-input-label for="reorder_level" value="Reorder level" />
                <x-text-input id="reorder_level" name="reorder_level" type="number" min="0" max="99999999.99" step="0.01"
                              :value="old('reorder_level', $ingredient->reorder_level)" aria-describedby="reorder-help" required />
                <p id="reorder-help" class="text-sm text-ink-secondary">A positive quantity at or below this level is marked Low stock.</p>
                <x-input-error :messages="$errors->get('reorder_level')" />
            </div>
        </div>

        <div class="flex items-center justify-end gap-4">
            <a href="{{ route('stock.index') }}" class="text-sm font-semibold text-ink-link hover:underline">Cancel</a>
            <x-primary-button>{{ $editing ? 'Save changes' : 'Add ingredient' }}</x-primary-button>
        </div>
    </form>
</x-app-layout>
