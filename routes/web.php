<?php

use App\Http\Controllers\BusinessController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SiteController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::resource('businesses', BusinessController::class)->except('destroy');
    Route::post('businesses/{business}/research', [BusinessController::class, 'research'])->name('businesses.research');
    Route::post('businesses/{business}/generate', [BusinessController::class, 'generate'])->name('businesses.generate');
    Route::patch('businesses/{business}/facts/{fact}', [BusinessController::class, 'reviewFact'])->name('businesses.facts.review');
    Route::get('sites/{site}/edit', [SiteController::class, 'edit'])->name('sites.edit');
    Route::patch('sites/{site}/sections/{section}', [SiteController::class, 'section'])->name('sites.sections.update');
    Route::post('sites/{site}/sections/{section}/regenerate', [SiteController::class, 'regenerate'])->name('sites.sections.regenerate');
    Route::post('sites/{site}/publish', [SiteController::class, 'publish'])->name('sites.publish');
    Route::delete('sites/{site}/publish', [SiteController::class, 'unpublish'])->name('sites.unpublish');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::get('/p/{site:slug}', [SiteController::class, 'public'])->name('sites.public');

require __DIR__.'/auth.php';
