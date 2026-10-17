<x-guest-layout>
    <div class="flex flex-col gap-1.5 mb-[18px]">
        <h2 class="text-[28px] font-bold text-ink">Welcome back</h2>
        <p class="text-sm text-ink-secondary">Log in to manage your restaurant inventory.</p>
    </div>

    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="flex flex-col gap-[18px]">
        @csrf

        <!-- Email Address -->
        <div class="flex flex-col gap-1.5">
            <x-input-label for="email" :value="__('Email')" class="text-[13px]" />
            <x-text-input id="email" type="email" name="email" :value="old('email')" placeholder="name@restaurant.com" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <!-- Password -->
        <div class="flex flex-col gap-1.5">
            <x-input-label for="password" :value="__('Password')" class="text-[13px]" />
            <x-text-input id="password" type="password" name="password" placeholder="••••••••" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" />
        </div>

        <div class="flex items-center justify-between">
            <label for="remember_me" class="inline-flex items-center gap-2">
                <input id="remember_me" type="checkbox" class="size-4 rounded border-line text-brand focus:ring-brand" name="remember">
                <span class="text-[13px] text-ink-secondary">{{ __('Remember me') }}</span>
            </label>

            @if (Route::has('password.request'))
                <a class="text-[13px] font-medium text-ink-link hover:underline" href="{{ route('password.request') }}">
                    {{ __('Forgot password?') }}
                </a>
            @endif
        </div>

        <x-primary-button class="w-full py-[13px]">
            {{ __('Log in') }}
        </x-primary-button>

        <p class="text-center text-sm text-ink-secondary">
            Don't have an account?
            <a href="{{ route('register') }}" class="font-semibold text-ink-link hover:underline">Sign up</a>
        </p>
    </form>
</x-guest-layout>
