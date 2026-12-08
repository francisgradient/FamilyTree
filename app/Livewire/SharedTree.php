<?php

namespace App\Livewire;

use App\Models\Tree;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** Read-only, login-free view of a tree reached through its secret share link. */
#[Layout('layouts.app')]
class SharedTree extends Component
{
    #[Locked]
    public Tree $tree;

    #[Locked]
    public string $token = '';

    public function mount(string $token): void
    {
        $this->tree = Tree::where('share_token', $token)->firstOrFail();
        $this->token = $token;
    }

    public function render()
    {
        // Sharing may have been switched off or the link regenerated since the page loaded
        abort_unless($this->tree->fresh()?->canBeViewedBy(null, $this->token), 404);

        return view('livewire.tree-canvas', [
            'payload' => $this->tree->payload(redactLiving: (bool) $this->tree->share_hide_living),
            'canEdit' => false,
            'canShare' => false,
            'shared' => true,
            'shareToken' => $this->token,
        ]);
    }
}
