<?php

use App\Http\Controllers\BusinessController;
use App\Http\Controllers\BusinessWorkflowController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SiteController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome', ['templates' => config('homepage-templates.templates')]);
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::resource('businesses', BusinessController::class)->except('destroy');
    Route::get('workflows/uploads', [BusinessWorkflowController::class, 'uploads'])->name('workflows.uploads');
    Route::get('workflows/research', [BusinessWorkflowController::class, 'research'])->name('workflows.research');
    Route::get('workflows/generation', [BusinessWorkflowController::class, 'generation'])->name('workflows.generation');
    Route::get('workflows/editing', [BusinessWorkflowController::class, 'editing'])->name('workflows.editing');
    Route::get('workflows/publishing', [BusinessWorkflowController::class, 'publishing'])->name('workflows.publishing');
    Route::get('businesses/{business}/uploads', [BusinessController::class, 'uploads'])->name('businesses.uploads');
    Route::post('businesses/{business}/uploads', [BusinessController::class, 'storeUploads'])->name('businesses.uploads.store');
    Route::get('businesses/{business}/research', [BusinessController::class, 'researchPage'])->name('businesses.research.page');
    Route::post('businesses/{business}/research', [BusinessController::class, 'research'])->name('businesses.research');
    Route::get('businesses/{business}/generation', [BusinessController::class, 'generationPage'])->name('businesses.generation');
    Route::post('businesses/{business}/generate', [BusinessController::class, 'generate'])->name('businesses.generate');
    Route::post('businesses/{business}/facts/clarify', [BusinessController::class, 'clarifyFact'])->name('businesses.facts.clarify');
    Route::get('sites/{site}/preview', [SiteController::class, 'preview'])->name('sites.preview');
    Route::get('sites/{site}/preview/images/{file}', [SiteController::class, 'previewImage'])->name('sites.preview.image');
    Route::patch('businesses/{business}/facts/{fact}', [BusinessController::class, 'reviewFact'])->name('businesses.facts.review');
    Route::get('sites/{site}/edit', [SiteController::class, 'edit'])->name('sites.edit');
    Route::patch('sites/{site}/sections/{section}', [SiteController::class, 'section'])->name('sites.sections.update');
    Route::patch('sites/{site}/sections/{section}/review', [SiteController::class, 'reviewSection'])->name('sites.sections.review');
    Route::post('sites/{site}/sections/{section}/regenerate', [SiteController::class, 'regenerate'])->name('sites.sections.regenerate');
    Route::post('sites/{site}/publish', [SiteController::class, 'publish'])->name('sites.publish');
    Route::delete('sites/{site}/publish', [SiteController::class, 'unpublish'])->name('sites.unpublish');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::get('/p/{site:slug}', [SiteController::class, 'public'])->name('sites.public');
Route::get('/p/{site:slug}/images/{file}', [SiteController::class, 'publicImage'])->name('sites.public.image');

require __DIR__.'/auth.php';
