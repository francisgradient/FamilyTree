<div>
@if ($member)
    @php
        $field = 'text-neutral-500';
        $rowBtn = 'w-full flex items-center gap-2.5 p-2 rounded-lg hover:bg-yellow-300/40 dark:hover:bg-neutral-800 transition text-left';
    @endphp

    {{-- Drawer: bottom sheet on phones, right-side panel from sm up --}}
    <aside
        wire:key="inspector-{{ $member->id }}"
        class="drawer-in fixed inset-x-0 bottom-0 max-h-[82dvh] rounded-t-2xl sm:rounded-none sm:inset-x-auto sm:top-14 sm:bottom-0 sm:right-0 sm:max-h-none sm:w-96 max-w-full bg-white dark:bg-ink-900 border-t-2 sm:border-t-0 sm:border-l-2 border-black dark:border-neutral-800 shadow-2xl flex flex-col z-40"
    >
        <div class="sm:hidden flex justify-center pt-2.5 pb-1 shrink-0">
            <div class="w-10 h-1 rounded-full bg-neutral-300 dark:bg-neutral-700"></div>
        </div>

        <div class="h-12 sm:h-14 px-4 border-b border-black/15 dark:border-neutral-800 flex items-center justify-between shrink-0">
            <h2 class="text-xs font-extrabold uppercase tracking-widest text-black dark:text-yellow-400">Member Profile</h2>
            <button type="button" x-on:click="$dispatch('deselect-member')" class="p-2 sm:p-1.5 rounded-lg hover:bg-yellow-300 dark:hover:bg-neutral-800 transition" aria-label="Close">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <div class="flex-1 overflow-y-auto p-4 sm:p-5 space-y-5 sm:space-y-6" style="padding-bottom: calc(1.25rem + env(safe-area-inset-bottom, 0px));">

            {{-- Summary --}}
            <div class="flex items-center gap-4">
                @if ($member->photo_path && ! $hideDetails)
                    <img src="{{ asset('storage/'.$member->photo_path) }}" alt="{{ $member->name }}" class="w-16 h-16 rounded-full object-cover border-2 border-black dark:border-yellow-400 shrink-0">
                @else
                    <div class="w-16 h-16 rounded-full border-2 flex items-center justify-center text-xl font-extrabold shrink-0 {{ \App\Support\Avatar::classes($member->gender) }}">{{ \App\Support\Avatar::initials($member->name) }}</div>
                @endif
                <div class="min-w-0 flex-1">
                    <h3 class="text-lg font-extrabold leading-tight truncate">{{ $member->name }}</h3>
                    <div class="flex items-center gap-2 mt-1">
                        <span class="px-2 py-0.5 rounded-full text-[11px] font-bold border {{ $member->is_living ? 'bg-yellow-400 text-black border-black' : 'bg-neutral-200 dark:bg-neutral-800 text-neutral-700 dark:text-neutral-300 border-neutral-400 dark:border-neutral-700' }}">
                            {{ $member->is_living ? 'Living' : 'Deceased' }}
                        </span>
                        <span class="text-xs font-medium text-neutral-500 dark:text-neutral-400 capitalize">{{ $member->gender }}</span>
                    </div>
                </div>
            </div>

            {{-- Actions --}}
            <div class="space-y-2">
                <button type="button" x-on:click="$dispatch('focus-branch', { id: '{{ $member->id }}' })"
                        class="w-full py-2 px-3 rounded-xl text-xs font-bold flex items-center justify-center gap-2 transition border-2 border-black bg-yellow-400 text-black hover:bg-yellow-300 shadow-[2px_2px_0_0_#000]">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="7"/><path stroke-linecap="round" d="M12 2v3m0 14v3M2 12h3m14 0h3"/><circle cx="12" cy="12" r="2" fill="currentColor"/></svg>
                    <span>Focus Branch on {{ \Illuminate\Support\Str::before($member->name, ' ') }}</span>
                </button>

                @if ($canEdit)
                    <div class="grid grid-cols-3 gap-2">
                        @foreach (['partner' => '+ Partner', 'child' => '+ Child', 'parent' => '+ Parent'] as $action => $label)
                            <button type="button" wire:click="$dispatch('member-action', { action: '{{ $action }}', id: {{ $member->id }} })"
                                    class="px-2 py-2 rounded-xl text-xs font-bold border border-black/25 dark:border-neutral-700 bg-neutral-100 dark:bg-neutral-900 hover:bg-yellow-400 hover:text-black hover:border-black transition text-center">{{ $label }}</button>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Details --}}
            <div class="space-y-3 text-xs border-t border-black/15 dark:border-neutral-800 pt-4">
                @if ($hideDetails)
                    <p class="flex items-start gap-2 text-neutral-500 leading-relaxed">
                        <svg class="w-4 h-4 shrink-0 mt-px" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z"/></svg>
                        Personal details of living people are hidden on shared trees.
                    </p>
                @else
                <div class="flex justify-between"><span class="{{ $field }}">Born</span><span class="font-semibold">{{ $member->birth_date?->format('M j, Y') ?? '—' }}</span></div>
                @unless ($member->is_living)
                    <div class="flex justify-between"><span class="{{ $field }}">Died</span><span class="font-semibold">{{ $member->death_date?->format('M j, Y') ?? '—' }}</span></div>
                @endunless
                <div class="flex justify-between gap-4"><span class="{{ $field }}">Location</span><span class="font-semibold text-right">{{ $member->location ?: '—' }}</span></div>
                <div class="flex justify-between gap-4"><span class="{{ $field }}">Occupation</span><span class="font-semibold text-right">{{ $member->occupation ?: '—' }}</span></div>
                @if ($member->notes)
                    <div class="pt-2">
                        <span class="{{ $field }} block mb-1">Notes</span>
                        <p class="text-neutral-800 dark:text-neutral-300 leading-relaxed bg-neutral-100 dark:bg-black/60 p-3 rounded-xl border border-black/15 dark:border-neutral-800 whitespace-pre-line">{{ $member->notes }}</p>
                    </div>
                @endif
                @endif
            </div>

            {{-- Relationships --}}
            <div class="space-y-4 border-t border-black/15 dark:border-neutral-800 pt-4">
                <div>
                    <h4 class="text-[11px] font-extrabold uppercase tracking-widest text-neutral-500 mb-2">Parents</h4>
                    <div class="space-y-1">
                        @forelse ($parents as $p)
                            <button type="button" x-on:click="$dispatch('focus-member', { id: '{{ $p->id }}' })" class="{{ $rowBtn }}">
                                <div class="w-7 h-7 rounded-full border flex items-center justify-center text-xs font-bold shrink-0 {{ \App\Support\Avatar::classes($p->gender) }}">{{ \App\Support\Avatar::initials($p->name) }}</div>
                                <div class="min-w-0 flex-1"><div class="text-xs font-semibold truncate">{{ $p->name }}</div></div>
                            </button>
                        @empty
                            <p class="text-xs text-neutral-400 italic">No parents linked</p>
                        @endforelse
                    </div>
                </div>

                <div>
                    <h4 class="text-[11px] font-extrabold uppercase tracking-widest text-neutral-500 mb-2">Partners &amp; Unions</h4>
                    <div class="space-y-2">
                        @forelse ($unions as $u)
                            @php $partner = $u->partners->firstWhere('id', '!=', $member->id); @endphp
                            <div class="p-2.5 rounded-xl border border-black/20 dark:border-neutral-800 bg-neutral-50 dark:bg-black/60 space-y-2">
                                <div class="flex items-center justify-between gap-2">
                                    @if ($partner)
                                        <button type="button" x-on:click="$dispatch('focus-member', { id: '{{ $partner->id }}' })" class="flex items-center gap-2 min-w-0 text-left hover:underline">
                                            <div class="w-7 h-7 rounded-full border flex items-center justify-center text-xs font-bold shrink-0 {{ \App\Support\Avatar::classes($partner->gender) }}">{{ \App\Support\Avatar::initials($partner->name) }}</div>
                                            <span class="text-xs font-semibold truncate">{{ $partner->name }}</span>
                                        </button>
                                    @else
                                        <span class="text-xs text-neutral-500 italic">Single Parent Union</span>
                                    @endif
                                    <div class="flex items-center gap-1.5 shrink-0">
                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-bold capitalize bg-yellow-300/60 dark:bg-neutral-800 text-black dark:text-yellow-400 border border-black/20 dark:border-neutral-700">{{ $u->status }}</span>
                                        @if ($canEdit)
                                            <button type="button" title="Edit relationship" wire:click="$dispatch('union-selected', { id: {{ $u->id }} })" class="p-1 rounded hover:bg-yellow-300 dark:hover:bg-neutral-700 text-neutral-500 hover:text-black dark:hover:text-white transition">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931z"/></svg>
                                            </button>
                                        @endif
                                    </div>
                                </div>
                                @if ($u->marriage_date && ! ($redact && $u->partners->contains('is_living', true)))
                                    <div class="text-[11px] text-neutral-500">Since {{ $u->marriage_date->format('M j, Y') }}</div>
                                @endif
                            </div>
                        @empty
                            <p class="text-xs text-neutral-400 italic">No partners linked</p>
                        @endforelse
                    </div>
                </div>

                <div>
                    <h4 class="text-[11px] font-extrabold uppercase tracking-widest text-neutral-500 mb-2">Children</h4>
                    <div class="space-y-1">
                        @forelse ($children as $c)
                            <button type="button" x-on:click="$dispatch('focus-member', { id: '{{ $c->id }}' })" class="{{ $rowBtn }}">
                                <div class="w-7 h-7 rounded-full border flex items-center justify-center text-xs font-bold shrink-0 {{ \App\Support\Avatar::classes($c->gender) }}">{{ \App\Support\Avatar::initials($c->name) }}</div>
                                <div class="min-w-0 flex-1"><div class="text-xs font-semibold truncate">{{ $c->name }}</div></div>
                            </button>
                        @empty
                            <p class="text-xs text-neutral-400 italic">No children linked</p>
                        @endforelse
                    </div>
                </div>
            </div>

            @if ($canEdit)
                <div class="pt-4 border-t border-black/15 dark:border-neutral-800 flex items-center gap-2">
                    <button type="button" wire:click="$dispatch('member-action', { action: 'edit', id: {{ $member->id }} })"
                            class="flex-1 py-2.5 rounded-xl text-xs font-bold bg-black dark:bg-yellow-400 text-white dark:text-black hover:bg-neutral-800 dark:hover:bg-yellow-300 transition">Edit Details</button>
                    <button type="button" wire:click="$set('confirmingDelete', true)"
                            class="px-3.5 py-2.5 rounded-xl text-xs font-bold border border-black/30 dark:border-neutral-700 hover:bg-black hover:text-white dark:hover:bg-white dark:hover:text-black transition">Delete</button>
                </div>
            @endif
        </div>
    </aside>

    {{-- Delete confirmation --}}
    @if ($confirmingDelete)
        <div class="fixed inset-0 z-50 bg-black/65 backdrop-blur-sm flex items-center justify-center p-4" wire:keydown.escape.window="$set('confirmingDelete', false)">
            <div class="bg-white dark:bg-ink-900 border-2 border-black dark:border-neutral-700 rounded-2xl shadow-[6px_6px_0_0_#000] dark:shadow-2xl w-full max-w-sm p-5 space-y-4">
                <div class="flex items-start gap-3">
                    <div class="w-10 h-10 rounded-xl bg-yellow-400 border-2 border-black text-black flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"/></svg>
                    </div>
                    <div>
                        <h3 class="text-base font-bold">Delete Member</h3>
                        <p class="text-sm text-neutral-600 dark:text-neutral-400 mt-1">Remove “{{ $member->name }}” from the family tree? Their relationship links will also be updated. This can’t be undone.</p>
                    </div>
                </div>
                <div class="flex items-center justify-end gap-2 pt-2">
                    <button type="button" wire:click="$set('confirmingDelete', false)" class="px-4 py-2 rounded-lg text-sm font-semibold border border-black/30 dark:border-neutral-700 hover:bg-neutral-100 dark:hover:bg-neutral-800 transition">Cancel</button>
                    <button type="button" wire:click="deleteMember" wire:loading.attr="disabled" class="px-4 py-2 rounded-lg text-sm font-bold bg-black dark:bg-yellow-400 text-white dark:text-black hover:bg-neutral-800 dark:hover:bg-yellow-300 transition">Delete</button>
                </div>
            </div>
        </div>
    @endif
@endif
</div>
