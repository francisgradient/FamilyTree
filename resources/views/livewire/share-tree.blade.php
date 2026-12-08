<div>
@if ($open)
    <div class="fixed inset-0 z-50 bg-black/65 backdrop-blur-sm flex items-end sm:items-center justify-center p-0 sm:p-4"
         x-on:click.self="$wire.close()" wire:keydown.escape.window="close">
        <div class="bg-white dark:bg-ink-900 border-t-2 sm:border-2 border-black dark:border-neutral-700 rounded-t-2xl sm:rounded-2xl shadow-[6px_6px_0_0_#000] dark:shadow-2xl w-full max-w-md overflow-hidden">

            <div class="px-5 py-4 border-b border-black/15 dark:border-neutral-800 flex items-center justify-between">
                <h3 class="text-base font-bold tracking-tight">Share “{{ $tree->name }}”</h3>
                <button type="button" wire:click="close" class="p-1.5 rounded-lg hover:bg-yellow-300 dark:hover:bg-neutral-800 transition" aria-label="Close">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <div class="p-5 space-y-4">
                @if ($url)
                    <p class="text-sm text-neutral-600 dark:text-neutral-400">
                        Anyone with this link can <span class="font-bold text-black dark:text-white">view</span> the tree without logging in. They can’t change anything.
                    </p>

                    <div
                        x-data="{
                            copied: false,
                            async copy() {
                                try { await navigator.clipboard.writeText($refs.link.value) }
                                catch (e) { $refs.link.select(); document.execCommand('copy') }
                                this.copied = true; setTimeout(() => (this.copied = false), 1800)
                            }
                        }"
                        class="flex items-stretch gap-2"
                    >
                        <input x-ref="link" type="text" readonly value="{{ $url }}" x-on:focus="$el.select()"
                               class="flex-1 min-w-0 px-3 py-2 text-xs rounded-lg bg-neutral-50 dark:bg-black border border-black/25 dark:border-neutral-700 focus:outline-none focus:ring-2 focus:ring-yellow-400">
                        <button type="button" x-on:click="copy()"
                                class="px-3 py-2 rounded-lg text-xs font-bold bg-yellow-400 hover:bg-yellow-300 border-2 border-black text-black shadow-[2px_2px_0_0_#000] transition whitespace-nowrap">
                            <span x-show="!copied">Copy link</span><span x-show="copied" x-cloak>Copied ✓</span>
                        </button>
                    </div>

                    <label class="flex items-start gap-2.5 p-3 rounded-xl bg-yellow-300/30 dark:bg-yellow-400/10 border border-black/25 dark:border-yellow-400/40 cursor-pointer">
                        <input type="checkbox" wire:model.live="hideLiving" class="mt-0.5 rounded border-black dark:border-neutral-600 accent-yellow-400">
                        <span class="text-xs leading-relaxed">
                            <span class="font-bold block">Hide details of living people</span>
                            <span class="text-neutral-600 dark:text-neutral-400">Viewers see their name and relationships only — no birth date, location, occupation, notes or photo.</span>
                        </span>
                    </label>

                    <div class="pt-3 border-t border-black/15 dark:border-neutral-800 flex items-center justify-between gap-2">
                        <button type="button" wire:click="disable" wire:confirm="Turn off sharing? The current link will stop working."
                                class="px-3 py-2 rounded-lg text-xs font-bold text-neutral-600 dark:text-neutral-400 hover:bg-black hover:text-white dark:hover:bg-white dark:hover:text-black transition">Turn off sharing</button>
                        <button type="button" wire:click="regenerate" wire:confirm="Create a new link? The old one will stop working."
                                class="px-3 py-2 rounded-lg text-xs font-semibold border border-black/30 dark:border-neutral-700 hover:bg-neutral-100 dark:hover:bg-neutral-800 transition">Regenerate link</button>
                    </div>
                @else
                    <p class="text-sm text-neutral-600 dark:text-neutral-400">
                        Sharing is <span class="font-bold text-black dark:text-white">off</span>. Turn it on to get a private, read-only link you can send to family — no account needed.
                    </p>
                    <button type="button" wire:click="enable" wire:loading.attr="disabled"
                            class="w-full px-4 py-2.5 rounded-lg text-sm font-bold bg-yellow-400 hover:bg-yellow-300 border-2 border-black text-black shadow-[2px_2px_0_0_#000] transition">Create share link</button>
                @endif
            </div>
        </div>
    </div>
@endif
</div>
