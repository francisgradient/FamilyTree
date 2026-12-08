<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Tree extends Model
{
    protected $fillable = ['name', 'share_token', 'share_hide_living'];

    protected $hidden = ['share_token'];

    protected function casts(): array
    {
        return ['share_hide_living' => 'boolean'];
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withPivot('role')->withTimestamps();
    }

    public function members(): HasMany
    {
        return $this->hasMany(Member::class);
    }

    public function unions(): HasMany
    {
        return $this->hasMany(Union::class);
    }

    public function roleFor(User $user): ?string
    {
        return $this->users()->whereKey($user->id)->first()?->pivot->role;
    }

    // ------------------------------------------------------------------ sharing

    public function isShared(): bool
    {
        return ! empty($this->share_token);
    }

    public function shareUrl(): ?string
    {
        return $this->share_token ? route('trees.shared', $this->share_token) : null;
    }

    public function enableSharing(): void
    {
        if (! $this->share_token) {
            $this->forceFill(['share_token' => Str::random(40)])->save();
        }
    }

    public function regenerateShareToken(): void
    {
        $this->forceFill(['share_token' => Str::random(40)])->save();
    }

    public function disableSharing(): void
    {
        $this->forceFill(['share_token' => null])->save();
    }

    /**
     * Can this viewer see the tree? Either a member (policy) or holder of the current share token.
     */
    public function canBeViewedBy(?User $user, ?string $token = null): bool
    {
        if ($token !== null && $this->share_token && hash_equals($this->share_token, $token)) {
            return true;
        }

        return $user !== null && $user->can('view', $this);
    }

    // ------------------------------------------------------------------ payload

    /**
     * Shape consumed by the Alpine canvas (same structure as the original `state`).
     * With $redactLiving, living people keep their name and relationships only.
     */
    public function payload(bool $redactLiving = false): array
    {
        $hide = fn (Member $m) => $redactLiving && $m->is_living;

        $members = $this->members()->get()->mapWithKeys(fn (Member $m) => [
            (string) $m->id => [
                'id' => (string) $m->id,
                'name' => $m->name,
                'gender' => $m->gender,
                'birthDate' => $hide($m) ? '' : ($m->birth_date?->format('Y-m-d') ?? ''),
                'deathDate' => $m->death_date?->format('Y-m-d') ?? '',
                'isLiving' => (bool) $m->is_living,
                'photo' => ! $hide($m) && $m->photo_path ? asset('storage/'.$m->photo_path) : '',
                'location' => $hide($m) ? '' : ($m->location ?? ''),
                'occupation' => $hide($m) ? '' : ($m->occupation ?? ''),
                'notes' => $hide($m) ? '' : ($m->notes ?? ''),
            ],
        ]);

        $unions = $this->unions()->with(['partners:id,is_living', 'children:id'])->get()->map(function (Union $u) use ($redactLiving) {
            $hasLivingPartner = $u->partners->contains(fn ($p) => $p->is_living);

            return [
                'id' => (string) $u->id,
                'status' => $u->status,
                'marriageDate' => $redactLiving && $hasLivingPartner ? '' : ($u->marriage_date?->format('Y-m-d') ?? ''),
                'partnerIds' => $u->partners->pluck('id')->map(fn ($id) => (string) $id)->values(),
                'childrenIds' => $u->children->pluck('id')->map(fn ($id) => (string) $id)->values(),
            ];
        })->values();

        return ['members' => $members, 'unions' => $unions];
    }
}
