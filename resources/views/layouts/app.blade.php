<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @if (request()->routeIs('trees.shared'))
        <meta name="robots" content="noindex, nofollow">
    @endif
    <title>{{ $title ?? config('app.name') }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    {{-- Apply saved theme before first paint --}}
    <script>
        if (localStorage.getItem('kinflow_theme') === 'dark') document.documentElement.classList.add('dark');
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-dvh w-screen overflow-hidden flex flex-col bg-[#fafaf7] dark:bg-ink-950 text-black dark:text-white">

    {{ $slot }}

    {{-- Toasts: window event `toast` ({message, type}); also dispatchable from Livewire --}}
    <div
        x-data="{
            toasts: [],
            push(d) {
                const t = { id: Date.now() + Math.random(), message: d.message, type: d.type || 'info', show: false };
                this.toasts.push(t);
                this.$nextTick(() => (t.show = true));
                setTimeout(() => { t.show = false; setTimeout(() => (this.toasts = this.toasts.filter(x => x.id !== t.id)), 220); }, 2800);
            }
        }"
        x-on:toast.window="push($event.detail)"
        class="fixed bottom-4 right-4 z-50 flex flex-col gap-2 pointer-events-none"
    >
        <template x-for="t in toasts" :key="t.id">
            <div
                x-show="t.show" x-transition.opacity.duration.200ms
                :class="{
                    'bg-yellow-400 text-black border-black font-bold': t.type === 'success',
                    'bg-black text-yellow-400 border-yellow-400 font-bold': t.type === 'error',
                    'bg-black dark:bg-white text-white dark:text-black border-black dark:border-white font-semibold': t.type === 'info'
                }"
                class="pointer-events-auto px-3.5 py-2 rounded-xl border-2 text-xs shadow-[3px_3px_0_0_#000] dark:shadow-lg"
                x-text="t.message"
            ></div>
        </template>
    </div>
</body>
</html>
