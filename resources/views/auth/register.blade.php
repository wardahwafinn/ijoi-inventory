<x-guest-layout>
    <div class="flex flex-col gap-1.5 mb-[18px]">
        <h2 class="text-[28px] font-bold text-ink">Create your account</h2>
        <p class="text-sm text-ink-secondary">Set up access for your restaurant team.</p>
    </div>

    <form method="POST" action="{{ route('register') }}" class="flex flex-col gap-[18px]">
        @csrf

        <!-- Name -->
        <div class="flex flex-col gap-1.5">
            <x-input-label for="name" :value="__('Full name')" class="text-[13px]" />
            <x-text-input id="name" type="text" name="name" :value="old('name')" placeholder="Enter your full name" required autofocus autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" />
        </div>

        <!-- Email Address -->
        <div class="flex flex-col gap-1.5">
            <x-input-label for="email" :value="__('Email')" class="text-[13px]" />
            <x-text-input id="email" type="email" name="email" :value="old('email')" placeholder="name@restaurant.com" required autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <!-- Role -->
        <div class="flex flex-col gap-1.5">
            <x-input-label for="role" :value="__('Role')" class="text-[13px]" />
            <x-select-input id="role" name="role" required>
                <option value="" disabled @selected(! old('role'))>Select a role (Manager or Staff)</option>
                @foreach (\App\Models\User::ROLES as $role)
                    <option value="{{ $role }}" @selected(old('role') === $role)>{{ ucfirst($role) }}</option>
                @endforeach
            </x-select-input>
            <x-input-error :messages="$errors->get('role')" />
        </div>

        <!-- Password -->
        <div class="flex flex-col gap-1.5">
            <x-input-label for="password" :value="__('Password')" class="text-[13px]" />
            <x-text-input id="password" type="password" name="password" placeholder="At least 8 characters" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password')" />
        </div>

        <!-- Confirm Password -->
        <div class="flex flex-col gap-1.5">
            <x-input-label for="password_confirmation" :value="__('Confirm password')" class="text-[13px]" />
            <x-text-input id="password_confirmation" type="password" name="password_confirmation" placeholder="Re-enter your password" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password_confirmation')" />
        </div>

        <x-primary-button class="w-full py-[13px]">
            {{ __('Create account') }}
        </x-primary-button>

        <p class="text-center text-sm text-ink-secondary">
            Already have an account?
            <a href="{{ route('login') }}" class="font-semibold text-ink-link hover:underline">Log in</a>
        </p>
    </form>
</x-guest-layout>
