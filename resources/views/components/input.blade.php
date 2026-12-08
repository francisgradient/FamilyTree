@props(['label', 'name', 'type' => 'text'])

<div>
    <label for="{{ $name }}" class="block text-xs font-semibold text-neutral-600 dark:text-neutral-400 mb-1">{{ $label }}</label>
    <input
        id="{{ $name }}"
        name="{{ $name }}"
        type="{{ $type }}"
        @if ($type !== 'password' && ! $attributes->has('value')) value="{{ old($name) }}" @endif
        {{ $attributes->merge(['class' => 'w-full px-3 py-2.5 text-base sm:text-sm rounded-lg bg-neutral-50 dark:bg-black border border-black/25 dark:border-neutral-700 focus:outline-none focus:ring-2 focus:ring-yellow-400 focus:border-black dark:focus:border-yellow-400 transition placeholder:text-neutral-500']) }}
    >
    @error($name)
        <p class="mt-1 text-xs font-semibold text-red-600 dark:text-red-400">{{ $message }}</p>
    @enderror
</div>
