@props(['variant' => 'primary'])

@php
    $base = 'inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg text-sm font-bold transition disabled:opacity-60';
    $variants = [
        'primary' => 'bg-yellow-400 hover:bg-yellow-300 border-2 border-black text-black shadow-[2px_2px_0_0_#000]',
        'dark' => 'bg-black dark:bg-yellow-400 text-white dark:text-black hover:bg-neutral-800 dark:hover:bg-yellow-300',
        'ghost' => 'border border-black/30 dark:border-neutral-700 hover:bg-neutral-100 dark:hover:bg-neutral-800',
    ];
@endphp

<button {{ $attributes->merge(['type' => 'submit', 'class' => $base.' '.($variants[$variant] ?? $variants['primary'])]) }}>
    {{ $slot }}
</button>
