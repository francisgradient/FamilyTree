<?php

namespace App\Livewire;

use App\Models\Tree;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

class UnionForm extends Component
{
    #[Locked]
    public Tree $tree;

    public bool $open = false;

    public ?int $unionId = null;

    public string $partnersLabel = '';

    public string $status = 'married';

    public string $marriageDate = '';

    public bool $confirmingRemove = false;

    #[On('union-selected')]
    public function openFor(int|string $id): void
    {
        $this->authorize('update', $this->tree);

        $union = $this->tree->unions()->with('partners')->findOrFail((int) $id);

        $this->unionId = $union->id;
        $this->partnersLabel = $union->partners->pluck('name')->join(' & ') ?: 'Unknown';
        $this->status = $union->status;
        $this->marriageDate = $union->marriage_date?->format('Y-m-d') ?? '';
        $this->confirmingRemove = false;
        $this->resetValidation();
        $this->open = true;
    }

    public function save(): void
    {
        $this->authorize('update', $this->tree);

        $this->validate([
            'status' => ['required', Rule::in(['married', 'partnered', 'divorced', 'widowed'])],
            'marriageDate' => ['nullable', 'date'],
        ]);

        $this->tree->unions()->findOrFail($this->unionId)->update([
            'status' => $this->status,
            'marriage_date' => $this->marriageDate ?: null,
        ]);

        $this->dispatch('tree-changed');
        $this->dispatch('toast', message: 'Updated relationship details', type: 'success');
        $this->close();
    }

    public function remove(): void
    {
        $this->authorize('update', $this->tree);

        $this->tree->unions()->findOrFail($this->unionId)->delete();

        $this->dispatch('tree-changed');
        $this->dispatch('toast', message: 'Removed union link', type: 'info');
        $this->close();
    }

    public function close(): void
    {
        $this->open = false;
        $this->confirmingRemove = false;
        $this->unionId = null;
    }

    public function render()
    {
        return view('livewire.union-form');
    }
}
