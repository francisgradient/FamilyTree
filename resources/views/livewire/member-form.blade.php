<div>
@if ($open)
    @php
        $input = 'w-full px-3 py-2 text-base sm:text-sm rounded-lg bg-neutral-50 dark:bg-black border border-black/25 dark:border-neutral-700 focus:outline-none focus:ring-2 focus:ring-yellow-400 focus:border-black dark:focus:border-yellow-400';
        $label = 'block text-xs font-semibold text-neutral-600 dark:text-neutral-400 mb-1';
        $ctx = 'p-3 rounded-xl bg-yellow-300/30 dark:bg-yellow-400/10 border border-black/25 dark:border-yellow-400/40';
        $ctxLabel = 'block text-xs font-bold text-black dark:text-yellow-300 mb-1';
    @endphp

    <div class="fixed inset-0 z-50 bg-black/65 backdrop-blur-sm flex items-end sm:items-center justify-center p-0 sm:p-4"
         x-on:click.self="$wire.close()" wire:keydown.escape.window="close">
        <div class="bg-white dark:bg-ink-900 border-t-2 sm:border-2 border-black dark:border-neutral-700 rounded-t-2xl sm:rounded-2xl shadow-[6px_6px_0_0_#000] dark:shadow-2xl w-full max-w-lg max-h-[92dvh] flex flex-col overflow-hidden">
            <div class="px-5 py-4 border-b border-black/15 dark:border-neutral-800 flex items-center justify-between">
                <h3 class="text-base font-bold tracking-tight truncate">{{ $title }}</h3>
                <button type="button" wire:click="close" class="p-1.5 rounded-lg hover:bg-yellow-300 dark:hover:bg-neutral-800 transition" aria-label="Close">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <form wire:submit="save" class="p-5 overflow-y-auto space-y-4">

                {{-- Photo --}}
                <div class="flex items-center gap-4">
                    <div class="w-16 h-16 rounded-full bg-yellow-300/40 dark:bg-neutral-800 flex items-center justify-center text-lg font-bold overflow-hidden shrink-0 border-2 border-black dark:border-neutral-600">
                        @if ($photo && $photo->isPreviewable())
                            <img src="{{ $photo->temporaryUrl() }}" class="w-full h-full object-cover" alt="">
                        @elseif ($existingPhotoUrl)
                            <img src="{{ $existingPhotoUrl }}" class="w-full h-full object-cover" alt="">
                        @else
                            <span class="text-neutral-500">{{ \App\Support\Avatar::initials($name ?: '?') }}</span>
                        @endif
                    </div>
                    <div class="flex-1 min-w-0">
                        <label class="{{ $label }}">Profile Photo</label>
                        <div class="flex items-center gap-2">
                            <label class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-neutral-100 dark:bg-neutral-800 hover:bg-yellow-300 dark:hover:bg-neutral-700 border border-black/30 dark:border-neutral-600 cursor-pointer transition">
                                <span wire:loading.remove wire:target="photo">Upload Photo</span>
                                <span wire:loading wire:target="photo">Uploading…</span>
                                <input type="file" wire:model="photo" accept="image/*" class="hidden">
                            </label>
                            @if ($photo || $existingPhotoUrl)
                                <button type="button" wire:click="removeCurrentPhoto" class="px-2.5 py-1.5 rounded-lg text-xs font-semibold text-neutral-600 dark:text-neutral-300 hover:bg-neutral-200 dark:hover:bg-neutral-800 transition">Remove</button>
                            @endif
                        </div>
                        @error('photo') <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>

                {{-- Contextual: child → which union --}}
                @if ($mode === 'child' && count($unionOptions))
                    <div class="{{ $ctx }}">
                        <label for="f-union" class="{{ $ctxLabel }}">Attach Child to Union</label>
                        <select id="f-union" wire:model="targetUnion" class="{{ $input }}">
                            @foreach ($unionOptions as $opt)
                                <option value="{{ $opt['id'] }}">{{ $opt['label'] }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                {{-- Contextual: partner → relationship --}}
                @if ($mode === 'partner')
                    <div class="grid grid-cols-2 gap-3 {{ $ctx }}">
                        <div>
                            <label for="f-pstatus" class="{{ $ctxLabel }}">Relationship Status</label>
                            <select id="f-pstatus" wire:model="partnerStatus" class="{{ $input }}">
                                <option value="married">Married</option>
                                <option value="partnered">Partnered</option>
                                <option value="divorced">Divorced</option>
                                <option value="widowed">Widowed</option>
                            </select>
                        </div>
                        <div>
                            <label for="f-pdate" class="{{ $ctxLabel }}">Marriage / Start Date</label>
                            <input id="f-pdate" type="date" wire:model="partnerDate" class="{{ $input }}">
                            @error('partnerDate') <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p> @enderror
                        </div>
                    </div>
                @endif

                {{-- Name & gender --}}
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div class="sm:col-span-2">
                        <label for="f-name" class="{{ $label }}">Full Name *</label>
                        <input id="f-name" type="text" wire:model="name" required autofocus placeholder="e.g. Clara Vance" class="{{ $input }}">
                        @error('name') <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="f-gender" class="{{ $label }}">Gender</label>
                        <select id="f-gender" wire:model="gender" class="{{ $input }}">
                            <option value="female">Female</option>
                            <option value="male">Male</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                </div>

                {{-- Dates --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="f-birth" class="{{ $label }}">Birth Date</label>
                        <input id="f-birth" type="date" wire:model="birthDate" class="{{ $input }}">
                        @error('birthDate') <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label for="f-death" class="text-xs font-semibold text-neutral-600 dark:text-neutral-400">Death Date</label>
                            <label class="inline-flex items-center gap-1.5 text-xs font-medium text-neutral-700 dark:text-neutral-300 cursor-pointer">
                                <input type="checkbox" wire:model.live="isLiving" class="rounded border-black dark:border-neutral-600 accent-yellow-400">
                                Living
                            </label>
                        </div>
                        <input id="f-death" type="date" wire:model="deathDate" @disabled($isLiving) class="{{ $input }} disabled:opacity-40">
                        @error('deathDate') <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>

                {{-- Location & occupation --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="f-loc" class="{{ $label }}">Location / Birthplace</label>
                        <input id="f-loc" type="text" wire:model="location" placeholder="e.g. Seattle, WA" class="{{ $input }}">
                    </div>
                    <div>
                        <label for="f-occ" class="{{ $label }}">Occupation</label>
                        <input id="f-occ" type="text" wire:model="occupation" placeholder="e.g. Architect" class="{{ $input }}">
                    </div>
                </div>

                <div>
                    <label for="f-notes" class="{{ $label }}">Notes / Biography</label>
                    <textarea id="f-notes" rows="3" wire:model="notes" placeholder="Add stories, milestones, or family notes..." class="{{ $input }} resize-none"></textarea>
                </div>

                <div class="pt-2 flex items-center justify-end gap-2 border-t border-black/15 dark:border-neutral-800">
                    <button type="button" wire:click="close" class="px-4 py-2 rounded-lg text-sm font-semibold border border-black/30 dark:border-neutral-700 hover:bg-neutral-100 dark:hover:bg-neutral-800 transition">Cancel</button>
                    <button type="submit" wire:loading.attr="disabled" wire:target="save,photo" class="px-4 py-2 rounded-lg text-sm font-bold bg-yellow-400 hover:bg-yellow-300 border-2 border-black text-black shadow-[2px_2px_0_0_#000] transition disabled:opacity-60">Save Member</button>
                </div>
            </form>
        </div>
    </div>
@endif
</div>
