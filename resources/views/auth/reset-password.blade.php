<x-guest-layout title="Reset password">
    <h1 class="text-xl font-extrabold tracking-tight">Choose a new password</h1>
    <p class="text-sm text-neutral-600 dark:text-neutral-400 mt-1 mb-6">Pick something you haven’t used before.</p>

    <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <x-input label="Email" name="email" type="email" required autofocus autocomplete="username" :value="old('email', $request->email)" />
        <x-input label="New password" name="password" type="password" required autocomplete="new-password" />
        <x-input label="Confirm password" name="password_confirmation" type="password" required autocomplete="new-password" />

        <x-button class="w-full">Reset password</x-button>
    </form>
</x-guest-layout>
