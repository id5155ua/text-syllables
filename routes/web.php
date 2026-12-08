<?php

use App\Http\Controllers\LocaleController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => auth()->check() ? redirect()->route('dashboard') : view('welcome'))
    ->name('home');

Route::post('locale/{locale}', [LocaleController::class, 'switch'])->name('locale.switch');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');

    Route::livewire('texts', 'pages::texts.index')->name('texts.index');
    Route::livewire('texts/create', 'pages::texts.create')->name('texts.create');
    Route::livewire('texts/{text}', 'pages::texts.show')->name('texts.show');
    Route::livewire('texts/{text}/edit', 'pages::texts.edit')->name('texts.edit');
});

require __DIR__.'/settings.php';
