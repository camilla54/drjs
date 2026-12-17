<?php

use App\Http\Controllers\DocumentController;
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', [ReportController::class, 'dashboard'])->name('dashboard');
    Route::middleware('can:statistics.view')->group(function () {
        Route::get('rapports/activite', [ReportController::class, 'pdf'])->can('reports.view')->name('reports.preview');
        Route::get('rapports/activite.pdf', [ReportController::class, 'pdf'])->can('reports.export')->name('reports.download');
    });
    Route::livewire('sports/clubs', 'pages::clubs')->can('clubs.manage')->name('clubs.index');
    Route::livewire('sports/activites', 'pages::activities')->can('activities.manage')->name('activities.index');
    Route::livewire('jeunesse/programmes', 'pages::programs')->can('programs.manage')->name('programs.index');
    Route::livewire('jeunesse/beneficiaires', 'pages::beneficiaries')->can('beneficiaries.manage')->name('beneficiaries.index');
    Route::livewire('administration/personnel', 'pages::staff')->can('staff.manage')->name('staff.index');
    Route::livewire('administration/courriers', 'pages::correspondence')->can('mail.manage')->name('mail.index');
    Route::prefix('administration/documents')->name('documents.')->middleware('can:documents.manage')->group(function () {
        Route::livewire('/', 'pages::documents')->name('index');
        Route::get('importer', [DocumentController::class, 'create'])->name('create');
        Route::post('/', [DocumentController::class, 'store'])->name('store');
        Route::get('{document}/consulter', [DocumentController::class, 'preview'])->name('preview');
        Route::get('{document}/telecharger', [DocumentController::class, 'download'])->name('download');
    });
    Route::livewire('administration/utilisateurs', 'pages::users')->can('users.manage')->name('users.index');
    Route::view('administration/roles', 'roles')->can('roles.manage')->name('roles.index');
});

require __DIR__.'/settings.php';
