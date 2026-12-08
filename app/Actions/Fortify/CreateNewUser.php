<?php

namespace App\Actions\Fortify;

use App\Models\Tree;
use App\Models\User;
use App\Support\SampleTree;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    /**
     * Validate and create a newly registered user, plus their first (empty) tree.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class)],
            'password' => ['required', 'string', Password::default(), 'confirmed'],
        ])->validate();

        return DB::transaction(function () use ($input) {
            $user = User::create([
                'name' => $input['name'],
                'email' => $input['email'],
                'password' => Hash::make($input['password']),
            ]);

            $tree = Tree::create(['name' => $user->name."'s Family"]);
            $tree->users()->attach($user, ['role' => 'owner']);

            // Uncomment to start every new account with the 5-generation sample tree:
            // SampleTree::populate($tree);

            return $user;
        });
    }
}
