<x-guest-layout title="Log in">
    <h1 class="text-xl font-extrabold tracking-tight">Welcome back</h1>
    <p class="text-sm text-neutral-600 dark:text-neutral-400 mt-1 mb-6">Log in to continue building your family tree.</p>

    @if (session('status'))
        <div class="mb-4 px-3 py-2 rounded-lg bg-yellow-300/40 dark:bg-yellow-400/10 border border-black/20 dark:border-yellow-400/40 text-xs font-semibold">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf
        <x-input label="Email" name="email" type="email" required autofocus autocomplete="username" placeholder="you@example.com" />
        <x-input label="Password" name="password" type="password" required autocomplete="current-password" placeholder="••••••••" />

        <div class="flex items-center justify-between">
            <label class="inline-flex items-center gap-2 text-xs font-medium text-neutral-700 dark:text-neutral-300 cursor-pointer">
                <input type="checkbox" name="remember" class="rounded border-black dark:border-neutral-600 accent-yellow-400">
                Remember me
            </label>
            @if (Route::has('password.request'))
                <a href="{{ route('password.request') }}" class="text-xs font-semibold underline underline-offset-2 hover:text-neutral-600 dark:hover:text-yellow-400">Forgot password?</a>
            @endif
        </div>

        <x-button class="w-full">Log in</x-button>
    </form>

    @if (Route::has('register'))
        <p class="mt-6 text-center text-xs text-neutral-600 dark:text-neutral-400">
            New to {{ config('app.name') }}?
            <a href="{{ route('register') }}" class="font-bold underline underline-offset-2 text-black dark:text-yellow-400">Create an account</a>
        </p>
    @endif
</x-guest-layout>
