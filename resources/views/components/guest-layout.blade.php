@props(['title' => null])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ? $title.' — ' : '' }}{{ config('app.name') }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <script>
        if (localStorage.getItem('kinflow_theme') === 'dark') document.documentElement.classList.add('dark');
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh text-black dark:text-white"
      style="background-color: var(--canvas-bg); background-image: radial-gradient(var(--dot-color) 1.25px, transparent 1.25px); background-size: 24px 24px;">

    <button
        type="button" title="Toggle Dark / Light Theme"
        onclick="document.documentElement.classList.toggle('dark'); localStorage.setItem('kinflow_theme', document.documentElement.classList.contains('dark') ? 'dark' : 'light')"
        class="fixed top-3 right-3 p-2 rounded-lg border border-black dark:border-neutral-700 bg-white dark:bg-neutral-900 hover:bg-yellow-300 dark:hover:bg-neutral-800 text-black dark:text-yellow-400 transition z-10"
    >
        <svg class="w-4 h-4 hidden dark:block" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2.25m6.364.386l-1.591 1.591M21 12h-2.25m-.386 6.364l-1.591-1.591M12 18.75V21m-4.773-4.227l-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0z"/></svg>
        <svg class="w-4 h-4 block dark:hidden" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21.752 15.002A9.718 9.718 0 0118 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 003 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 009.002-5.998z"/></svg>
    </button>

    <main class="min-h-dvh flex flex-col items-center justify-center px-4 py-10">
        <a href="/" class="flex items-center gap-2.5 mb-6">
            <div class="w-10 h-10 rounded-xl bg-yellow-400 border-2 border-black dark:border-yellow-400 flex items-center justify-center text-black shadow-[3px_3px_0_0_#000] dark:shadow-none">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2.25" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v4.5m0 0l-4.5 3m4.5-3l4.5 3M7.5 12v4.5m9-4.5v4.5M5.25 18.75h4.5m4.5 0h4.5M9.75 4.5h4.5"/></svg>
            </div>
            <span class="font-extrabold text-xl tracking-tight uppercase">{{ config('app.name') }}</span>
        </a>

        <div class="w-full max-w-md bg-white dark:bg-ink-900 border-2 border-black dark:border-neutral-700 rounded-2xl shadow-[6px_6px_0_0_#000] dark:shadow-2xl p-6 sm:p-8">
            {{ $slot }}
        </div>

        <p class="mt-6 text-xs text-neutral-500 dark:text-neutral-500">Build and manage your family tree.</p>
    </main>
</body>
</html>
