<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\SearchController;

Route::get('/', [SearchController::class, 'index'])->name('search.form');
Route::post('/search', [SearchController::class, 'search'])->name('search.process');
Route::post('/save-selection', [SearchController::class, 'saveSelection'])->name('search.save');
