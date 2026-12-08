<?php

namespace App\Policies;

use App\Models\Tree;
use App\Models\User;

class TreePolicy
{
    public function view(User $user, Tree $tree): bool
    {
        return $tree->roleFor($user) !== null;
    }

    public function update(User $user, Tree $tree): bool
    {
        return in_array($tree->roleFor($user), ['owner', 'editor'], true);
    }

    public function share(User $user, Tree $tree): bool
    {
        return $tree->roleFor($user) === 'owner';
    }

    public function delete(User $user, Tree $tree): bool
    {
        return $tree->roleFor($user) === 'owner';
    }
}
