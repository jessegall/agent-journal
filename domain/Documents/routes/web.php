<?php

declare(strict_types=1);

use Domain\Documents\Http\Pages\DocumentShowPage;
use Domain\Documents\Http\Pages\DocumentsIndexPage;
use Illuminate\Support\Facades\Route;

Route::get('/documents', DocumentsIndexPage::class)->name('documents.index');
Route::get('/documents/{document}', DocumentShowPage::class)->name('documents.show');
