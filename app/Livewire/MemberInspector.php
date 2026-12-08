<?php

namespace App\Livewire;

use App\Models\Tree;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

class MemberInspector extends Component
{
    #[Locked]
    public Tree $tree;

    /** Set only on the public share page; grants read access and turns on privacy redaction. */
    #[Locked]
    public ?string $shareToken = null;

    #[Locked]
    public ?int $memberId = null;

    public bool $confirmingDelete = false;

    protected function allowed(): bool
    {
        return $this->tree->fresh()?->canBeViewedBy(auth()->user(), $this->shareToken) ?? false;
    }

    #[On('member-selected')]
    public function select(int|string $id): void
    {
        $this->confirmingDelete = false;

        if (! $this->allowed()) {
            $this->memberId = null;

            return;
        }

        // Ignore ids that are not part of this tree
        $this->memberId = $this->tree->members()->whereKey((int) $id)->exists() ? (int) $id : null;
    }

    #[On('member-deselected')]
    public function clear(): void
    {
        $this->memberId = null;
        $this->confirmingDelete = false;
    }

    /** Re-render after a save elsewhere (render() reloads from the DB). */
    #[On('tree-changed')]
    public function refresh(int|string|null $reveal = null): void
    {
        //
    }

    public function deleteMember(): void
    {
        $this->authorize('update', $this->tree);

        $member = $this->tree->members()->findOrFail($this->memberId);

        DB::transaction(function () use ($member) {
            if ($member->photo_path) {
                Storage::disk('public')->delete($member->photo_path);
            }
            $member->delete(); // pivot rows cascade
            // A union with no partners left is meaningless
            $this->tree->unions()->whereDoesntHave('partners')->delete();
        });

        $name = $member->name;
        $this->memberId = null;
        $this->confirmingDelete = false;

        $this->dispatch('tree-changed');
        $this->dispatch('toast', message: "Deleted {$name}", type: 'info');
    }

    public function render()
    {
        if (! $this->memberId || ! $this->allowed()) {
            return view('livewire.member-inspector', ['member' => null]);
        }

        $member = $this->tree->members()->find($this->memberId);

        if (! $member) {
            return view('livewire.member-inspector', ['member' => null]);
        }

        $parentUnion = $this->tree->unions()
            ->whereHas('children', fn ($q) => $q->where('members.id', $member->id))
            ->with('partners')
            ->first();

        $unions = $this->tree->unions()
            ->whereHas('partners', fn ($q) => $q->where('members.id', $member->id))
            ->with(['partners', 'children'])
            ->get();

        $redact = $this->shareToken !== null && $this->tree->share_hide_living;

        return view('livewire.member-inspector', [
            'member' => $member,
            'parents' => $parentUnion?->partners ?? collect(),
            'unions' => $unions,
            'children' => $unions->flatMap->children->unique('id')->values(),
            'canEdit' => auth()->check() && auth()->user()->can('update', $this->tree),
            'hideDetails' => $redact && $member->is_living,
            'redact' => $redact,
        ]);
    }
}
