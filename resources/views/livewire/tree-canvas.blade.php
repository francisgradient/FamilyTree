<div class="flex flex-col flex-1 min-h-0">

    {{-- Everything the canvas owns lives in one wire:ignore scope so Livewire never morphs it --}}
    <div
        wire:ignore
        x-data="treeCanvas(@js($payload), @js($canEdit))"
        x-on:tree-updated.window="load($event.detail.payload)"
        x-on:focus-member.window="reveal($event.detail.id)"
        x-on:focus-branch.window="focusBranch($event.detail.id)"
        x-on:deselect-member.window="deselect()"
        x-on:keydown.escape.window="deselect()"
        class="contents"
    >
        {{-- ============ HEADER ============ --}}
        <header class="h-14 shrink-0 border-b-2 border-black dark:border-neutral-800 bg-white dark:bg-ink-900 px-2.5 sm:px-4 flex items-center justify-between gap-2 z-40">
            <div class="flex items-center gap-3 min-w-0">
                <div class="flex items-center gap-2 shrink-0">
                    <div class="w-8 h-8 rounded-lg bg-yellow-400 border-2 border-black dark:border-yellow-400 flex items-center justify-center text-black shadow-[2px_2px_0_0_#000] dark:shadow-none">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.25" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v4.5m0 0l-4.5 3m4.5-3l4.5 3M7.5 12v4.5m9-4.5v4.5M5.25 18.75h4.5m4.5 0h4.5M9.75 4.5h4.5"/></svg>
                    </div>
                    <span class="font-extrabold text-base tracking-tight uppercase hidden sm:inline">{{ config('app.name') }}</span>
                </div>
                <div class="hidden md:flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-yellow-300/60 dark:bg-neutral-900 text-black dark:text-neutral-200 border border-black/20 dark:border-neutral-700 shrink-0">
                    <span class="w-2 h-2 rounded-full bg-black dark:bg-yellow-400"></span>
                    <span x-text="stats"></span>
                </div>
                @if ($shared)
                    <span class="hidden sm:inline-flex items-center gap-1 px-2 py-1 rounded-full text-[10px] font-extrabold uppercase tracking-wider bg-black text-yellow-400 dark:bg-yellow-400 dark:text-black shrink-0">
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        Read-only
                    </span>
                @endif
            </div>

            {{-- Search --}}
            <div class="relative flex-1 max-w-xs sm:max-w-sm" x-on:click.outside="searchOpen = false">
                <svg class="w-4 h-4 text-neutral-500 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 104.5 4.5a7.5 7.5 0 0012.15 12.15z"/></svg>
                <input
                    type="text" autocomplete="off" placeholder="Search family members..."
                    x-model="query" x-on:input="runSearch()" x-on:focus="runSearch()"
                    class="w-full pl-9 pr-3 py-1.5 text-sm rounded-lg bg-neutral-100 dark:bg-black border border-black/25 dark:border-neutral-700 focus:outline-none focus:ring-2 focus:ring-yellow-400 focus:border-black dark:focus:border-yellow-400 transition placeholder:text-neutral-500"
                >
                <div x-show="searchOpen" x-cloak class="absolute left-0 right-0 mt-1.5 bg-white dark:bg-ink-900 border-2 border-black dark:border-neutral-700 rounded-xl shadow-[4px_4px_0_0_#000] dark:shadow-2xl overflow-hidden max-h-72 overflow-y-auto z-50">
                    <template x-if="results.length === 0">
                        <div class="p-3 text-xs text-neutral-400 text-center">No matching family members</div>
                    </template>
                    <template x-for="r in results" :key="r.id">
                        <button type="button" x-on:click="pick(r.id)" class="w-full px-3 py-2 flex items-center gap-2.5 hover:bg-yellow-300/40 dark:hover:bg-neutral-800 transition text-left border-b border-neutral-100 dark:border-neutral-800 last:border-0">
                            <div class="w-7 h-7 rounded-full border overflow-hidden flex items-center justify-center text-xs font-semibold shrink-0"
                                 :class="r.photo ? 'border-black dark:border-neutral-600' : r.avatarClass">
                                <template x-if="r.photo"><img :src="r.photo" alt="" class="w-full h-full object-cover"></template>
                                <template x-if="!r.photo"><span x-text="r.initials"></span></template>
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="text-xs font-semibold truncate" x-text="r.name"></div>
                                <div class="text-[11px] text-neutral-400 truncate" x-text="r.sub"></div>
                            </div>
                        </button>
                    </template>
                </div>
            </div>

            {{-- Right: theme + user menu --}}
            <div class="flex items-center gap-1.5 shrink-0">
                @if ($canShare)
                    <button type="button" x-on:click="$wire.dispatch('open-share')" title="Share this tree"
                            class="px-2.5 py-1.5 text-xs font-bold rounded-lg border border-black dark:border-yellow-400 bg-yellow-400 text-black hover:bg-yellow-300 transition flex items-center gap-1.5 shadow-[2px_2px_0_0_#000] dark:shadow-none">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7.217 10.907a2.25 2.25 0 100 2.186m0-2.186c.18.324.283.696.283 1.093s-.103.77-.283 1.093m0-2.186l9.566-5.314m-9.566 7.5l9.566 5.314m0 0a2.25 2.25 0 103.935 2.186 2.25 2.25 0 00-3.935-2.186zm0-12.814a2.25 2.25 0 103.933-2.185 2.25 2.25 0 00-3.933 2.185z"/></svg>
                        <span class="hidden sm:inline">Share</span>
                    </button>
                @endif

                <button
                    type="button" title="Toggle Dark / Light Theme"
                    x-on:click="document.documentElement.classList.toggle('dark'); localStorage.setItem('kinflow_theme', document.documentElement.classList.contains('dark') ? 'dark' : 'light')"
                    class="p-2 md:p-1.5 rounded-lg border border-black dark:border-neutral-700 bg-white dark:bg-neutral-900 hover:bg-yellow-300 dark:hover:bg-neutral-800 text-black dark:text-yellow-400 transition"
                >
                    <svg class="w-4 h-4 hidden dark:block" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2.25m6.364.386l-1.591 1.591M21 12h-2.25m-.386 6.364l-1.591-1.591M12 18.75V21m-4.773-4.227l-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0z"/></svg>
                    <svg class="w-4 h-4 block dark:hidden" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21.752 15.002A9.718 9.718 0 0118 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 003 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 009.002-5.998z"/></svg>
                </button>

                @auth
                <div class="relative" x-data="{ open: false }" x-on:click.outside="open = false">
                    <button type="button" x-on:click="open = !open" title="Account" class="w-8 h-8 rounded-full bg-yellow-400 border-2 border-black text-black text-xs font-extrabold flex items-center justify-center">
                        {{ Str::of(auth()->user()->name)->explode(' ')->map(fn ($p) => Str::substr($p, 0, 1))->take(2)->implode('') }}
                    </button>
                    <div x-show="open" x-cloak class="absolute right-0 mt-2 w-52 rounded-2xl bg-white dark:bg-ink-900 border-2 border-black dark:border-neutral-700 shadow-[4px_4px_0_0_#000] dark:shadow-2xl p-2 z-50">
                        <div class="px-2.5 py-1.5 text-[11px] font-semibold text-neutral-600 dark:text-neutral-400 border-b border-neutral-200 dark:border-neutral-800 truncate">{{ auth()->user()->email }}</div>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="w-full text-left px-3 py-2.5 rounded-xl text-xs font-semibold hover:bg-yellow-300/60 dark:hover:bg-neutral-800 transition">Log out</button>
                        </form>
                    </div>
                </div>
                @else
                    <a href="{{ route('login') }}" class="px-3 py-1.5 text-xs font-bold rounded-lg border-2 border-black bg-yellow-400 text-black hover:bg-yellow-300 transition shadow-[2px_2px_0_0_#000]">Log in</a>
                @endauth
            </div>
        </header>

        {{-- ============ CANVAS ============ --}}
        <div class="relative flex-1 overflow-hidden flex">
            <main id="canvas-viewport" x-ref="viewport" class="relative flex-1 h-full overflow-hidden">

                {{-- Empty state --}}
                <div x-show="isEmpty" x-cloak class="absolute inset-0 flex flex-col items-center justify-center p-6 text-center z-20 pointer-events-none">
                    <div class="pointer-events-auto bg-white dark:bg-ink-900 border-2 border-black dark:border-neutral-700 rounded-2xl p-8 max-w-md shadow-[6px_6px_0_0_#000] dark:shadow-2xl">
                        <div class="w-14 h-14 mx-auto mb-4 rounded-xl bg-yellow-400 border-2 border-black text-black flex items-center justify-center">
                            <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 003.741-.479 3 3 0 00-4.682-2.72m.94 3.198l.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0112 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 016 18.719m12 0a5.971 5.971 0 00-.941-3.197m0 0A5.995 5.995 0 0012 12.75a5.995 5.995 0 00-5.058 2.772m0 0a3 3 0 00-4.681 2.72 8.986 8.986 0 003.74.477m.94-3.197a5.971 5.971 0 00-.94 3.197M15 6.75a3 3 0 11-6 0 3 3 0 016 0zm6 3a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0zm-13.5 0a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0z"/></svg>
                        </div>
                        <h2 class="text-lg font-bold tracking-tight mb-1.5">Start Your Family Tree</h2>
                        <p class="text-sm text-neutral-600 dark:text-neutral-400 mb-6">Add your first family member to begin building your tree.</p>
                        <template x-if="canEdit">
                            <button type="button" x-on:click="addFirst()" class="px-4 py-2 rounded-lg bg-yellow-400 hover:bg-yellow-300 border-2 border-black text-black text-sm font-bold transition shadow-[2px_2px_0_0_#000]">+ Add First Member</button>
                        </template>
                    </div>
                </div>

                {{-- World --}}
                <div id="canvas-world" x-ref="world" class="absolute top-0 left-0 w-0 h-0">
                    <svg x-ref="svg" class="absolute top-0 left-0 overflow-visible pointer-events-none" width="1" height="1"></svg>
                    <div x-ref="markers" class="absolute top-0 left-0 pointer-events-none"></div>
                    <div x-ref="badges" class="absolute top-0 left-0"></div>
                    <div x-ref="nodes" class="absolute top-0 left-0"></div>
                </div>

                {{-- Focus bar --}}
                <div x-show="focus.id" x-cloak x-on:mousedown.stop x-on:touchstart.stop x-on:click.stop
                     class="absolute top-2.5 sm:top-3 left-1/2 -translate-x-1/2 z-30 w-[calc(100vw-1.25rem)] sm:w-auto max-w-[95vw] flex flex-wrap items-center justify-center gap-1.5 sm:gap-2 px-2.5 sm:px-3 py-1.5 sm:py-2 rounded-2xl bg-white dark:bg-ink-900 border-2 border-black dark:border-yellow-400 shadow-[4px_4px_0_0_#000] dark:shadow-[4px_4px_0_0_#facc15]">
                    <div class="flex items-center gap-2 pr-2 border-r border-black/15 dark:border-neutral-700">
                        <div class="w-6 h-6 rounded-full border border-black dark:border-neutral-600 shrink-0 overflow-hidden" x-html="focus.avatarHtml"></div>
                        <div class="leading-tight">
                            <div class="text-[9px] sm:text-[10px] font-bold uppercase tracking-wider text-black dark:text-yellow-400">Focused</div>
                            <div class="text-xs font-bold max-w-[110px] sm:max-w-[130px] truncate" x-text="focus.name"></div>
                        </div>
                    </div>

                    <div class="flex items-center gap-1 bg-neutral-100 dark:bg-black px-1.5 sm:px-2 py-0.5 sm:py-1 rounded-xl border border-black/20 dark:border-neutral-700">
                        <span class="text-[11px] font-semibold text-neutral-600 dark:text-neutral-400 mr-0.5" title="Generations Up (Ancestors)">Up ↑</span>
                        <button type="button" x-on:click="stepFocus(-1, 0)" class="w-7 h-7 sm:w-5 sm:h-5 rounded-md flex items-center justify-center text-sm sm:text-xs font-bold hover:bg-yellow-300 dark:hover:bg-neutral-800 transition">−</button>
                        <span class="w-4 text-center text-xs font-extrabold tabular-nums dark:text-yellow-400" x-text="focus.up"></span>
                        <button type="button" x-on:click="stepFocus(1, 0)" class="w-7 h-7 sm:w-5 sm:h-5 rounded-md flex items-center justify-center text-sm sm:text-xs font-bold hover:bg-yellow-300 dark:hover:bg-neutral-800 transition">+</button>
                    </div>

                    <div class="flex items-center gap-1 bg-neutral-100 dark:bg-black px-1.5 sm:px-2 py-0.5 sm:py-1 rounded-xl border border-black/20 dark:border-neutral-700">
                        <span class="text-[11px] font-semibold text-neutral-600 dark:text-neutral-400 mr-0.5" title="Generations Down (Descendants)">Down ↓</span>
                        <button type="button" x-on:click="stepFocus(0, -1)" class="w-7 h-7 sm:w-5 sm:h-5 rounded-md flex items-center justify-center text-sm sm:text-xs font-bold hover:bg-yellow-300 dark:hover:bg-neutral-800 transition">−</button>
                        <span class="w-4 text-center text-xs font-extrabold tabular-nums dark:text-yellow-400" x-text="focus.down"></span>
                        <button type="button" x-on:click="stepFocus(0, 1)" class="w-7 h-7 sm:w-5 sm:h-5 rounded-md flex items-center justify-center text-sm sm:text-xs font-bold hover:bg-yellow-300 dark:hover:bg-neutral-800 transition">+</button>
                    </div>

                    <div class="flex items-center gap-1">
                        <button type="button" x-on:click="preset(0, 6)"
                                :class="focus.up === 0 && focus.down === 6 ? 'bg-yellow-400 text-black border-black' : 'bg-white dark:bg-neutral-900 border-black/30 dark:border-neutral-700'"
                                class="px-2 sm:px-2.5 py-1.5 sm:py-1 rounded-lg text-[11px] font-semibold border hover:bg-yellow-400 hover:text-black hover:border-black transition whitespace-nowrap">
                            <span class="sm:hidden">Branch (0↑/6↓)</span><span class="hidden sm:inline">Branch From Here (0↑ / 6↓)</span>
                        </button>
                        <button type="button" x-on:click="preset(6, 6)"
                                :class="focus.up === 6 && focus.down === 6 ? 'bg-yellow-400 text-black border-black' : 'bg-white dark:bg-neutral-900 border-black/30 dark:border-neutral-700'"
                                class="px-2 sm:px-2.5 py-1.5 sm:py-1 rounded-lg text-[11px] font-semibold border hover:bg-yellow-400 hover:text-black hover:border-black transition whitespace-nowrap">
                            <span class="sm:hidden">6↑ / 6↓</span><span class="hidden sm:inline">Hourglass (6↑ / 6↓)</span>
                        </button>
                    </div>

                    <button type="button" x-on:click="exitFocus()" class="px-2.5 py-1.5 sm:py-1 rounded-lg text-[11px] font-bold bg-black dark:bg-white text-white dark:text-black hover:bg-neutral-800 dark:hover:bg-neutral-200 transition flex items-center gap-1 whitespace-nowrap">
                        <span>✕</span><span>Full Tree</span>
                    </button>
                </div>

                {{-- Legend --}}
                <div x-show="!focus.id" class="hidden lg:flex items-center gap-3 absolute top-3 left-3 px-3 py-1.5 rounded-xl bg-white/95 dark:bg-ink-900/95 border border-black/25 dark:border-neutral-800 text-[11px] font-medium text-neutral-700 dark:text-neutral-300 shadow-xs z-20 pointer-events-none">
                    <span class="flex items-center gap-1.5"><span class="w-4 h-0.5 bg-black dark:bg-white inline-block"></span> Married</span>
                    <span class="flex items-center gap-1.5"><span class="w-4 h-0 border-t-2 border-dashed border-yellow-600 dark:border-yellow-400 inline-block"></span> Partnered</span>
                    <span class="flex items-center gap-1.5"><span class="w-4 h-0 border-t-2 border-dashed border-neutral-500 inline-block"></span> Divorced</span>
                    <span class="flex items-center gap-1.5"><span class="w-4 h-0.5 bg-neutral-400 inline-block"></span> Widowed</span>
                </div>

                {{-- Zoom controls --}}
                <div x-on:mousedown.stop x-on:touchstart.stop x-on:click.stop
                     class="absolute bottom-3 left-3 sm:bottom-4 sm:left-4 flex items-center gap-0.5 sm:gap-1 p-1 rounded-xl bg-white dark:bg-ink-900 border-2 border-black dark:border-neutral-700 shadow-[3px_3px_0_0_#000] dark:shadow-lg z-30"
                     style="margin-bottom: env(safe-area-inset-bottom, 0px);">
                    <button type="button" x-on:click="zoomOut()" title="Zoom Out" class="p-2.5 sm:p-2 rounded-lg hover:bg-yellow-300 dark:hover:bg-neutral-800 transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 12h-15"/></svg>
                    </button>
                    <span class="w-11 sm:w-12 text-center text-xs font-bold tabular-nums dark:text-yellow-400" x-text="zoomPct + '%'"></span>
                    <button type="button" x-on:click="zoomIn()" title="Zoom In" class="p-2.5 sm:p-2 rounded-lg hover:bg-yellow-300 dark:hover:bg-neutral-800 transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                    </button>
                    <div class="w-px h-5 bg-black/15 dark:bg-neutral-700 mx-0.5"></div>
                    <button type="button" x-on:click="fit()" title="Fit to Screen" class="p-2.5 sm:p-2 rounded-lg hover:bg-yellow-300 dark:hover:bg-neutral-800 transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 3.75v4.5m0-4.5h4.5m-4.5 0L9 9M3.75 20.25v-4.5m0 4.5h4.5m-4.5 0L9 15M20.25 3.75h-4.5m4.5 0v4.5m0-4.5L15 9m5.25 11.25h-4.5m4.5 0v-4.5m0 4.5L15 15"/></svg>
                    </button>
                    <button type="button" x-on:click="resetView()" title="Reset View (100%)" class="p-2.5 sm:p-2 rounded-lg hover:bg-yellow-300 dark:hover:bg-neutral-800 transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182"/></svg>
                    </button>
                </div>
            </main>
        </div>
    </div>

    {{-- Livewire children live outside the wire:ignore canvas scope --}}
    <livewire:member-inspector :tree="$tree" :share-token="$shareToken" />
    @if ($canEdit)
        <livewire:member-form :tree="$tree" />
        <livewire:union-form :tree="$tree" />
    @endif
    @if ($canShare)
        <livewire:share-tree :tree="$tree" />
    @endif
</div>
