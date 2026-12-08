<?php

use App\Http\Controllers\TreeRedirectController;
use App\Livewire\SharedTree;
use App\Livewire\TreeCanvas;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/trees');

// Public, read-only view via secret link (no login). Throttled to make token guessing impractical.
Route::livewire('/shared/{token}', SharedTree::class)
    ->middleware('throttle:60,1')
    ->name('trees.shared');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/trees', TreeRedirectController::class)->name('trees.index');

    // Livewire 4 route helper; Route::get('/trees/{tree}', TreeCanvas::class) also works
    Route::livewire('/trees/{tree}', TreeCanvas::class)->name('trees.show');
});
