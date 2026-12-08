<?php

namespace App\Livewire;

use App\Models\Tree;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

#[Layout('layouts.app')]
class TreeCanvas extends Component
{
    #[Locked]
    public Tree $tree;

    public function mount(Tree $tree): void
    {
        $this->authorize('view', $tree);
        $this->tree = $tree;
    }

    /**
     * Fired by the form/inspector components after any change.
     * Pushes fresh data to the Alpine canvas, optionally centring a member.
     */
    #[On('tree-changed')]
    public function refreshCanvas(int|string|null $reveal = null): void
    {
        $this->skipRender();
        $this->dispatch('tree-updated', payload: $this->tree->payload());

        if ($reveal) {
            $this->dispatch('focus-member', id: (string) $reveal);
        }
    }

    public function render()
    {
        return view('livewire.tree-canvas', [
            'payload' => $this->tree->payload(),
            'canEdit' => auth()->user()->can('update', $this->tree),
            'canShare' => auth()->user()->can('share', $this->tree),
            'shared' => false,
            'shareToken' => null,
        ]);
    }
}
