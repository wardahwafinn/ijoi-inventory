<x-app-layout title="Add expiration record">
    <x-page-header title="Add expiration record" subtitle="Record a perishable item batch and its expiry date.">
        <x-slot:breadcrumb>
            <a href="{{ route('expiry.index') }}" class="font-medium text-ink-link hover:underline">Expiration Dates</a>
            <span class="text-ink-secondary">/</span>
            <span class="text-ink-secondary">Add record</span>
        </x-slot:breadcrumb>
    </x-page-header>

    @include('expiry._form')
</x-app-layout>
