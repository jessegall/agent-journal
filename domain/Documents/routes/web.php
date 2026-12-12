<?php

declare(strict_types=1);

use Domain\Documents\Http\Controllers\CreateDocumentController;
use Domain\Documents\Http\Pages\DocumentShowPage;
use Domain\Documents\Http\Pages\DocumentsIndexPage;
use Illuminate\Support\Facades\Route;

Route::page('/documents', DocumentsIndexPage::class)->name('documents.index');
Route::page('/documents/{document}', DocumentShowPage::class)->name('documents.show');
Route::post('/documents', CreateDocumentController::class)->name('documents.store');
