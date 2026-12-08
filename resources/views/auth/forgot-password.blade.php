<x-guest-layout title="Forgot password">
    <h1 class="text-xl font-extrabold tracking-tight">Forgot your password?</h1>
    <p class="text-sm text-neutral-600 dark:text-neutral-400 mt-1 mb-6">Enter your email and we’ll send you a link to choose a new one.</p>

    @if (session('status'))
        <div class="mb-4 px-3 py-2 rounded-lg bg-yellow-300/40 dark:bg-yellow-400/10 border border-black/20 dark:border-yellow-400/40 text-xs font-semibold">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
        @csrf
        <x-input label="Email" name="email" type="email" required autofocus placeholder="you@example.com" />
        <x-button class="w-full">Email reset link</x-button>
    </form>

    <p class="mt-6 text-center text-xs">
        <a href="{{ route('login') }}" class="font-bold underline underline-offset-2">Back to log in</a>
    </p>
</x-guest-layout>
