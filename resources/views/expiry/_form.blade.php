{{-- Shared by create.blade.php and edit.blade.php. Needs $record and $ingredients. --}}
@php
    $isEdit = $record->exists;
    $errorClass = 'border-[1.5px] !border-danger-fg';
@endphp

@if ($errors->any())
    <div role="alert" class="flex items-center gap-2.5 w-full max-w-[780px] rounded-lg border border-danger-fg bg-danger-bg px-4 py-3">
        <img src="{{ asset('images/icons/alert.svg') }}" alt="" width="18" height="18" class="size-[18px] shrink-0">
        <p class="text-sm font-medium text-danger-fg">
            Please fix {{ $errors->count() }} {{ Str::plural('error', $errors->count()) }} before saving this record.
        </p>
    </div>
@endif

<form method="POST" action="{{ $isEdit ? route('expiry.update', $record) : route('expiry.store') }}" novalidate
      class="w-full max-w-[780px] rounded-xl border border-line bg-white px-5 py-6 sm:px-7 sm:py-[26px] flex flex-col gap-5">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <h2 class="text-[17px] font-semibold text-ink">Record information</h2>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
        <div class="flex flex-col gap-1.5">
            <x-input-label for="ingredient_id" value="Product" />
            <x-select-input id="ingredient_id" name="ingredient_id" required :class="$errors->has('ingredient_id') ? $errorClass : ''">
                <option value="" disabled @selected(! old('ingredient_id', $record->ingredient_id))>Select a product</option>
                @foreach ($ingredients as $ingredient)
                    <option value="{{ $ingredient->id }}" @selected((string) old('ingredient_id', $record->ingredient_id) === (string) $ingredient->id)>{{ $ingredient->name }}</option>
                @endforeach
            </x-select-input>
            <x-input-error :messages="$errors->get('ingredient_id')" />
        </div>

        <div class="flex flex-col gap-1.5">
            <x-input-label for="batch_number" value="Batch number" />
            <x-text-input id="batch_number" name="batch_number" :value="old('batch_number', $record->batch_number)" placeholder="e.g. B-2230" maxlength="30" required
                          :class="$errors->has('batch_number') ? $errorClass : ''" />
            <x-input-error :messages="$errors->get('batch_number')" />
        </div>

        <div class="flex flex-col gap-1.5">
            <x-input-label for="quantity" value="Quantity" />
            <x-text-input id="quantity" name="quantity" type="number" step="0.01" min="0.01" placeholder="0" required
                          :value="old('quantity', $record->quantity !== null ? (float) $record->quantity : null)"
                          :class="$errors->has('quantity') ? $errorClass : ''" />
            <x-input-error :messages="$errors->get('quantity')" />
        </div>

        <div class="flex flex-col gap-1.5">
            <x-input-label for="unit" value="Unit" />
            <x-select-input id="unit" name="unit" required :class="$errors->has('unit') ? $errorClass : ''">
                <option value="" disabled @selected(! old('unit', $record->unit))>Select a unit</option>
                @foreach (\App\Models\ExpiryRecord::UNITS as $unit)
                    <option value="{{ $unit }}" @selected(old('unit', $record->unit) === $unit)>{{ $unit }}</option>
                @endforeach
            </x-select-input>
            <x-input-error :messages="$errors->get('unit')" />
        </div>

        <div class="flex flex-col gap-1.5">
            <x-input-label for="received_date" value="Received date" />
            <x-text-input id="received_date" name="received_date" type="date" :max="today()->toDateString()" required
                          :value="old('received_date', $record->received_date?->toDateString())"
                          :class="$errors->has('received_date') ? $errorClass : ''" />
            <x-input-error :messages="$errors->get('received_date')" />
        </div>

        <div class="flex flex-col gap-1.5">
            <x-input-label for="expiry_date" value="Expiry date" />
            <x-text-input id="expiry_date" name="expiry_date" type="date" required
                          :min="old('received_date', $record->received_date?->toDateString())"
                          :value="old('expiry_date', $record->expiry_date?->toDateString())"
                          :class="$errors->has('expiry_date') ? $errorClass : ''" />
            <x-input-error :messages="$errors->get('expiry_date')" />
        </div>
            <script>document.getElementById('received_date')?.addEventListener('change', (e) => {
                document.getElementById('expiry_date').min = e.target.value;
             });</script>


        <div class="flex flex-col gap-1.5">
            <x-input-label for="storage_location" value="Storage location" />
            <x-select-input id="storage_location" name="storage_location" required :class="$errors->has('storage_location') ? $errorClass : ''">
                <option value="" disabled @selected(! old('storage_location', $record->storage_location))>Select a location</option>
                @foreach (\App\Models\ExpiryRecord::STORAGE_LOCATIONS as $location)
                    <option value="{{ $location }}" @selected(old('storage_location', $record->storage_location) === $location)>{{ $location }}</option>
                @endforeach
            </x-select-input>
            <x-input-error :messages="$errors->get('storage_location')" />
        </div>

        <div class="flex flex-col gap-1.5">
            <x-input-label for="notes" value="Notes (optional)" />
            <x-text-input id="notes" name="notes" :value="old('notes', $record->notes)" placeholder="e.g. Keep below 4°C" maxlength="500"
                          :class="$errors->has('notes') ? $errorClass : ''" />
            <x-input-error :messages="$errors->get('notes')" />
        </div>

        @if ($isEdit)
            <div class="flex flex-col gap-1.5">
                <x-input-label for="inventory_status" value="Inventory status" />
                <x-select-input id="inventory_status" name="inventory_status" required :class="$errors->has('inventory_status') ? $errorClass : ''">
                    @foreach (\App\Models\ExpiryRecord::INVENTORY_STATUSES as $value => $label)
                        <option value="{{ $value }}" @selected(old('inventory_status', $record->inventory_status) === $value)>{{ $label }}</option>
                    @endforeach
                </x-select-input>
                <x-input-error :messages="$errors->get('inventory_status')" />
            </div>

            <div class="flex flex-col gap-1.5">
                <x-input-label for="expiry_status" value="Expiry status (auto-calculated)" />
                <x-text-input id="expiry_status" :value="$record->expiryStatusLabel()" disabled />
            </div>
        @endif
    </div>

    @unless ($isEdit)
        <div class="flex items-center gap-2.5 rounded-lg bg-muted px-3.5 py-3">
            <img src="{{ asset('images/icons/info.svg') }}" alt="" width="18" height="18" class="size-[18px] shrink-0">
            <p class="text-sm text-ink-secondary">
                Expiry status is calculated automatically: Expired = before today, Near Expiry = 0 to {{ \App\Models\ExpiryRecord::NEAR_EXPIRY_DAYS }} days left, Fresh = more than {{ \App\Models\ExpiryRecord::NEAR_EXPIRY_DAYS }} days left.
            </p>
        </div>
    @endunless

    <div class="flex justify-end gap-3 pt-1.5">
        <a href="{{ $isEdit ? route('expiry.show', $record) : route('expiry.index') }}"
           class="inline-flex items-center justify-center px-5 py-[11px] bg-white border border-line rounded-lg font-semibold text-[15px] text-ink hover:bg-muted">Cancel</a>
        <x-primary-button>{{ $isEdit ? 'Save changes' : 'Save record' }}</x-primary-button>
    </div>
</form>
