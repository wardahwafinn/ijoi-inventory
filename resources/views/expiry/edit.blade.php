<x-app-layout title="Edit expiration record">
    <x-page-header title="Edit expiration record" subtitle="Update details for batch {{ $record->batch_number }} ({{ $record->ingredient->name }}).">
        <x-slot:breadcrumb>
            <a href="{{ route('expiry.index') }}" class="font-medium text-ink-link hover:underline">Expiration Dates</a>
            <span class="text-ink-secondary">/</span>
            <span class="text-ink-secondary">Edit record</span>
        </x-slot:breadcrumb>
    </x-page-header>

    @include('expiry._form')
</x-app-layout>
