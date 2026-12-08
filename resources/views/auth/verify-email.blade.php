<x-guest-layout title="Verify email">
    <h1 class="text-xl font-extrabold tracking-tight">Verify your email</h1>
    <p class="text-sm text-neutral-600 dark:text-neutral-400 mt-1 mb-6">
        We sent a verification link to <span class="font-semibold">{{ auth()->user()->email }}</span>. Click it to unlock your family tree.
    </p>

    @if (session('status') == 'verification-link-sent')
        <div class="mb-4 px-3 py-2 rounded-lg bg-yellow-300/40 dark:bg-yellow-400/10 border border-black/20 dark:border-yellow-400/40 text-xs font-semibold">A new verification link has been sent.</div>
    @endif

    <div class="flex items-center justify-between gap-3">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <x-button>Resend email</x-button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <x-button variant="ghost">Log out</x-button>
        </form>
    </div>
</x-guest-layout>
