<?php

namespace App\Livewire;

use App\Models\Member;
use App\Models\Tree;
use App\Models\Union;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithFileUploads;

class MemberForm extends Component
{
    use WithFileUploads;

    #[Locked]
    public Tree $tree;

    public bool $open = false;

    /** create | edit | partner | child | parent */
    public string $mode = 'create';

    public ?int $targetId = null;

    public string $title = 'Add Family Member';

    // Member fields
    public string $name = '';
    public string $gender = 'female';
    public string $birthDate = '';
    public bool $isLiving = true;
    public string $deathDate = '';
    public string $location = '';
    public string $occupation = '';
    public string $notes = '';

    // Photo
    public $photo = null;
    public ?string $existingPhotoUrl = null;
    public bool $removePhoto = false;

    // Contextual: partner
    public string $partnerStatus = 'married';
    public string $partnerDate = '';

    // Contextual: child (which union to attach to)
    public string $targetUnion = '';
    public array $unionOptions = [];

    #[On('member-action')]
    public function openFor(string $action, int|string|null $id = null): void
    {
        $this->authorize('update', $this->tree);
        $this->resetForm();

        $this->mode = $action;
        $this->targetId = $id ? (int) $id : null;
        $target = $this->targetId ? $this->tree->members()->findOrFail($this->targetId) : null;

        match (true) {
            $action === 'edit' && $target => $this->fillFrom($target),
            $action === 'partner' && $target => $this->title = "Add Partner for {$target->name}",
            $action === 'parent' && $target => $this->title = "Add Parent of {$target->name}",
            $action === 'child' && $target => $this->prepareChild($target),
            default => $this->mode = 'create',
        };

        $this->open = true;
    }

    protected function fillFrom(Member $m): void
    {
        $this->title = "Edit {$m->name}";
        $this->name = $m->name;
        $this->gender = $m->gender;
        $this->birthDate = $m->birth_date?->format('Y-m-d') ?? '';
        $this->isLiving = (bool) $m->is_living;
        $this->deathDate = $m->death_date?->format('Y-m-d') ?? '';
        $this->location = $m->location ?? '';
        $this->occupation = $m->occupation ?? '';
        $this->notes = $m->notes ?? '';
        $this->existingPhotoUrl = $m->photo_path ? asset('storage/'.$m->photo_path) : null;
    }

    protected function prepareChild(Member $target): void
    {
        $this->title = "Add Child of {$target->name}";

        $unions = $this->tree->unions()
            ->whereHas('partners', fn ($q) => $q->where('members.id', $target->id))
            ->with('partners')->get();

        if ($unions->isEmpty()) {
            return;
        }

        $this->unionOptions = $unions->map(function (Union $u) use ($target) {
            $other = $u->partners->firstWhere('id', '!=', $target->id);

            return [
                'id' => (string) $u->id,
                'label' => $other
                    ? "{$target->name} & {$other->name} (".ucfirst($u->status).')'
                    : "{$target->name} (Single Parent)",
            ];
        })->all();

        $this->unionOptions[] = ['id' => '__new__', 'label' => "{$target->name} (New Single-Parent Union)"];
        $this->targetUnion = $this->unionOptions[0]['id'];
    }

    public function updatedIsLiving(): void
    {
        if ($this->isLiving) {
            $this->deathDate = '';
        }
    }

    public function removeCurrentPhoto(): void
    {
        $this->photo = null;
        $this->removePhoto = true;
        $this->existingPhotoUrl = null;
    }

    public function save(): void
    {
        $this->authorize('update', $this->tree);

        $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'gender' => ['required', Rule::in(['female', 'male', 'other'])],
            'birthDate' => ['nullable', 'date'],
            'deathDate' => ['nullable', 'date', Rule::when($this->birthDate !== '', 'after_or_equal:birthDate')],
            'location' => ['nullable', 'string', 'max:120'],
            'occupation' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'photo' => ['nullable', 'image', 'max:2048'],
            'partnerStatus' => ['required', Rule::in(['married', 'partnered', 'divorced', 'widowed'])],
            'partnerDate' => ['nullable', 'date'],
        ]);

        $target = $this->targetId ? $this->tree->members()->findOrFail($this->targetId) : null;

        // A member has one parent union (union_children.member_id is unique)
        if ($this->mode === 'parent' && $target) {
            $existing = $this->parentUnionOf($target);
            if ($existing && $existing->partners()->count() >= 2) {
                $this->addError('name', "{$target->name} already has two parents.");

                return;
            }
        }

        $member = DB::transaction(function () use ($target) {
            $attrs = [
                'name' => trim($this->name),
                'gender' => $this->gender,
                'birth_date' => $this->birthDate ?: null,
                'is_living' => $this->isLiving,
                'death_date' => $this->isLiving ? null : ($this->deathDate ?: null),
                'location' => $this->location ?: null,
                'occupation' => $this->occupation ?: null,
                'notes' => $this->notes ?: null,
            ];

            if ($this->mode === 'edit' && $target) {
                $attrs['photo_path'] = $this->resolvePhoto($target->photo_path);
                $target->update($attrs);

                return $target;
            }

            $attrs['photo_path'] = $this->resolvePhoto(null);
            $member = $this->tree->members()->create($attrs);

            match ($this->mode) {
                'partner' => $this->linkPartner($target, $member),
                'child' => $this->linkChild($target, $member),
                'parent' => $this->linkParent($target, $member),
                default => null,
            };

            return $member;
        });

        $this->dispatch('tree-changed', reveal: $member->id);
        $this->dispatch('toast', message: $this->mode === 'edit' ? "Updated {$member->name}" : "Added {$member->name}", type: 'success');
        $this->close();
    }

    protected function resolvePhoto(?string $current): ?string
    {
        $disk = Storage::disk('public');

        if ($this->removePhoto && $current) {
            $disk->delete($current);
            $current = null;
        }

        if ($this->photo) {
            if ($current) {
                $disk->delete($current);
            }
            $current = $this->photo->store("trees/{$this->tree->id}/members", 'public');
        }

        return $current;
    }

    protected function parentUnionOf(Member $m): ?Union
    {
        return $this->tree->unions()
            ->whereHas('children', fn ($q) => $q->where('members.id', $m->id))
            ->first();
    }

    protected function linkPartner(?Member $target, Member $new): void
    {
        if (! $target) {
            return;
        }

        $union = $this->tree->unions()->create([
            'status' => $this->partnerStatus,
            'marriage_date' => $this->partnerDate ?: null,
        ]);
        $union->partners()->attach($target->id, ['position' => 0]);
        $union->partners()->attach($new->id, ['position' => 1]);
    }

    protected function linkChild(?Member $target, Member $new): void
    {
        if (! $target) {
            return;
        }

        $union = null;

        if ($this->targetUnion !== '' && $this->targetUnion !== '__new__') {
            $union = $this->tree->unions()
                ->whereHas('partners', fn ($q) => $q->where('members.id', $target->id))
                ->find((int) $this->targetUnion);
        }

        if (! $union) {
            $union = $this->tree->unions()->create(['status' => 'partnered']);
            $union->partners()->attach($target->id, ['position' => 0]);
        }

        $union->children()->attach($new->id, ['position' => $union->children()->count()]);
    }

    protected function linkParent(?Member $target, Member $new): void
    {
        if (! $target) {
            return;
        }

        $existing = $this->parentUnionOf($target);

        if ($existing) {
            $existing->partners()->attach($new->id, ['position' => $existing->partners()->count()]);

            return;
        }

        $union = $this->tree->unions()->create(['status' => 'married']);
        $union->partners()->attach($new->id, ['position' => 0]);
        $union->children()->attach($target->id, ['position' => 0]);
    }

    public function close(): void
    {
        $this->resetForm();
        $this->open = false;
    }

    protected function resetForm(): void
    {
        $this->reset([
            'mode', 'targetId', 'title', 'name', 'gender', 'birthDate', 'isLiving', 'deathDate',
            'location', 'occupation', 'notes', 'photo', 'existingPhotoUrl', 'removePhoto',
            'partnerStatus', 'partnerDate', 'targetUnion', 'unionOptions',
        ]);
        $this->resetValidation();
    }

    public function render()
    {
        return view('livewire.member-form');
    }
}
