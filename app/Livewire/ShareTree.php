<?php

namespace App\Livewire;

use App\Models\Tree;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

class ShareTree extends Component
{
    #[Locked]
    public Tree $tree;

    public bool $open = false;

    public ?string $url = null;

    public bool $hideLiving = true;

    #[On('open-share')]
    public function openModal(): void
    {
        $this->authorize('share', $this->tree);
        $this->tree->refresh();
        $this->syncState();
        $this->open = true;
    }

    public function enable(): void
    {
        $this->authorize('share', $this->tree);
        $this->tree->enableSharing();
        $this->syncState();
        $this->dispatch('toast', message: 'Sharing turned on', type: 'success');
    }

    public function regenerate(): void
    {
        $this->authorize('share', $this->tree);
        $this->tree->regenerateShareToken();
        $this->syncState();
        $this->dispatch('toast', message: 'New link created — the old one no longer works', type: 'success');
    }

    public function disable(): void
    {
        $this->authorize('share', $this->tree);
        $this->tree->disableSharing();
        $this->syncState();
        $this->dispatch('toast', message: 'Sharing turned off', type: 'info');
    }

    public function updatedHideLiving(): void
    {
        $this->authorize('share', $this->tree);
        $this->tree->forceFill(['share_hide_living' => $this->hideLiving])->save();
    }

    public function close(): void
    {
        $this->open = false;
    }

    protected function syncState(): void
    {
        $this->url = $this->tree->shareUrl();
        $this->hideLiving = (bool) $this->tree->share_hide_living;
    }

    public function render()
    {
        return view('livewire.share-tree');
    }
}
