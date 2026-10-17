<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-ink antialiased">
        <div class="min-h-screen flex flex-col lg:flex-row bg-page">
            <!-- Brand panel -->
            <div class="bg-sidebar lg:w-[560px] shrink-0 flex flex-col justify-center gap-7 p-8 lg:p-14">
                <div class="size-[52px] rounded-xl bg-brand flex items-center justify-center text-[28px] font-bold text-ink">I</div>
                <h1 class="text-[28px] lg:text-[34px] font-bold text-white">Ijoi's Restaurant Inventory System</h1>
                <p class="text-base text-[#e6ebf0]">Keep every ingredient, order and expiry date under control in one place.</p>
                <ul class="hidden lg:flex flex-col gap-3.5">
                    @foreach (['Track stock levels in real time', 'Monitor product expiration dates', 'Manage supplier orders', 'Generate inventory reports'] as $feature)
                        <li class="flex items-center gap-3">
                            <span class="size-5 rounded-full bg-brand flex items-center justify-center text-xs font-bold text-ink">✓</span>
                            <span class="text-[15px] font-medium text-white">{{ $feature }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>

            <!-- Form side -->
            <div class="flex-1 flex items-center justify-center p-6 lg:p-0">
                <div class="w-full max-w-[400px]">
                    {{ $slot }}
                </div>
            </div>
        </div>
    </body>
</html>
