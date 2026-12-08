<x-guest-layout title="Confirm password">
    <h1 class="text-xl font-extrabold tracking-tight">Confirm your password</h1>
    <p class="text-sm text-neutral-600 dark:text-neutral-400 mt-1 mb-6">This is a secure area. Please confirm your password to continue.</p>

    <form method="POST" action="{{ route('password.confirm') }}" class="space-y-4">
        @csrf
        <x-input label="Password" name="password" type="password" required autofocus autocomplete="current-password" />
        <x-button class="w-full">Confirm</x-button>
    </form>
</x-guest-layout>
