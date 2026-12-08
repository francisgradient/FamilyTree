<div>
@if ($open)
    <div class="fixed inset-0 z-50 bg-black/65 backdrop-blur-sm flex items-center justify-center p-4"
         x-on:click.self="$wire.close()" wire:keydown.escape.window="close">
        <div class="bg-white dark:bg-ink-900 border-2 border-black dark:border-neutral-700 rounded-2xl shadow-[6px_6px_0_0_#000] dark:shadow-2xl w-full max-w-md overflow-hidden">
            <div class="px-5 py-4 border-b border-black/15 dark:border-neutral-800 flex items-center justify-between">
                <h3 class="text-base font-bold">Edit Relationship</h3>
                <button type="button" wire:click="close" class="p-1.5 rounded-lg hover:bg-yellow-300 dark:hover:bg-neutral-800 transition" aria-label="Close">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <form wire:submit="save" class="p-5 space-y-4">
                <p class="text-sm font-bold text-black dark:text-yellow-400 bg-yellow-300/35 dark:bg-black border border-black/15 dark:border-neutral-800 px-3 py-2 rounded-lg">{{ $partnersLabel }}</p>

                <div>
                    <label for="union-status" class="block text-xs font-semibold text-neutral-600 dark:text-neutral-400 mb-1">Status</label>
                    <select id="union-status" wire:model="status" class="w-full px-3 py-2 text-base sm:text-sm rounded-lg bg-neutral-50 dark:bg-black border border-black/25 dark:border-neutral-700 focus:outline-none focus:ring-2 focus:ring-yellow-400">
                        <option value="married">Married</option>
                        <option value="partnered">Partnered</option>
                        <option value="divorced">Divorced</option>
                        <option value="widowed">Widowed</option>
                    </select>
                    @error('status') <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="union-date" class="block text-xs font-semibold text-neutral-600 dark:text-neutral-400 mb-1">Marriage / Start Date</label>
                    <input id="union-date" type="date" wire:model="marriageDate" class="w-full px-3 py-2 text-base sm:text-sm rounded-lg bg-neutral-50 dark:bg-black border border-black/25 dark:border-neutral-700 focus:outline-none focus:ring-2 focus:ring-yellow-400">
                    @error('marriageDate') <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p> @enderror
                </div>

                <div class="pt-2 flex items-center justify-between border-t border-black/15 dark:border-neutral-800">
                    @if ($confirmingRemove)
                        <div class="flex items-center gap-2">
                            <button type="button" wire:click="remove" class="px-3 py-2 rounded-lg text-xs font-bold bg-black text-white dark:bg-white dark:text-black">Yes, remove</button>
                            <button type="button" wire:click="$set('confirmingRemove', false)" class="px-3 py-2 rounded-lg text-xs font-semibold text-neutral-600 dark:text-neutral-400">Keep</button>
                        </div>
                    @else
                        <button type="button" wire:click="$set('confirmingRemove', true)" class="px-3 py-2 rounded-lg text-xs font-bold text-neutral-600 dark:text-neutral-400 hover:bg-black hover:text-white dark:hover:bg-white dark:hover:text-black transition">Remove Union</button>
                    @endif

                    <div class="flex items-center gap-2">
                        <button type="button" wire:click="close" class="px-4 py-2 rounded-lg text-sm font-semibold border border-black/30 dark:border-neutral-700 hover:bg-neutral-100 dark:hover:bg-neutral-800 transition">Cancel</button>
                        <button type="submit" wire:loading.attr="disabled" class="px-4 py-2 rounded-lg text-sm font-bold bg-yellow-400 hover:bg-yellow-300 border-2 border-black text-black shadow-[2px_2px_0_0_#000] transition">Save</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endif
</div>
