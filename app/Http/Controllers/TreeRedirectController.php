<?php

namespace App\Http\Controllers;

use App\Models\Tree;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TreeRedirectController extends Controller
{
    /** /trees → the user's first tree (created on demand). */
    public function __invoke(Request $request): RedirectResponse
    {
        $user = $request->user();

        $tree = $user->trees()->orderBy('trees.id')->first();

        if (! $tree) {
            $tree = Tree::create(['name' => $user->name."'s Family"]);
            $tree->users()->attach($user, ['role' => 'owner']);
        }

        return redirect()->route('trees.show', $tree);
    }
}
