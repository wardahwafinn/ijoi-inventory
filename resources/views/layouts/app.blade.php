<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ isset($title) ? $title.' · ' : '' }}{{ config('app.name') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-ink antialiased">
        <div x-data="{ sidebarOpen: false }" class="min-h-screen bg-page lg:flex">
            @include('layouts.sidebar')

            <!-- Mobile top bar -->
            <div class="lg:hidden flex items-center justify-between bg-sidebar px-4 py-3">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-3">
                    <span class="size-[34px] rounded-[9px] bg-brand flex items-center justify-center text-base font-bold text-ink">I</span>
                    <span class="text-base font-semibold text-white">Ijoi's Inventory</span>
                </a>
                <button type="button" @click="sidebarOpen = true" class="text-white p-2" aria-label="Open menu">
                    <svg class="size-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
            </div>

            <!-- Page Content -->
            <main class="flex-1 min-w-0 px-4 py-6 lg:px-[34px] lg:pt-10 lg:pb-[34px] flex flex-col gap-6">
                {{ $slot }}
            </main>
        </div>

        <x-toast />
        <x-confirm-delete />
    </body>
</html>
