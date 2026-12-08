<x-guest-layout title="Create account">
    <h1 class="text-xl font-extrabold tracking-tight">Create your account</h1>
    <p class="text-sm text-neutral-600 dark:text-neutral-400 mt-1 mb-6">Start a family tree you can keep and share.</p>

    <form method="POST" action="{{ route('register') }}" class="space-y-4">
        @csrf
        <x-input label="Full name" name="name" required autofocus autocomplete="name" placeholder="Clara Vance" />
        <x-input label="Email" name="email" type="email" required autocomplete="username" placeholder="you@example.com" />
        <x-input label="Password" name="password" type="password" required autocomplete="new-password" placeholder="At least 8 characters" />
        <x-input label="Confirm password" name="password_confirmation" type="password" required autocomplete="new-password" placeholder="Repeat password" />

        <x-button class="w-full">Create account</x-button>
    </form>

    <p class="mt-6 text-center text-xs text-neutral-600 dark:text-neutral-400">
        Already have an account?
        <a href="{{ route('login') }}" class="font-bold underline underline-offset-2 text-black dark:text-yellow-400">Log in</a>
    </p>
</x-guest-layout>
