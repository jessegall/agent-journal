<?php

declare(strict_types=1);

use App\Http\Navigation\DeclaredPages;
use Domain\Documents\Http\Controllers\AskDocumentFeedbackPageController;
use Domain\Documents\Http\Controllers\CloseDraftPageController;
use Domain\Documents\Http\Controllers\CreateDocumentPageController;
use Domain\Documents\Http\Controllers\CreateReportPageController;
use Domain\Documents\Http\Controllers\DocumentsController;
use Domain\Documents\Http\Controllers\OpenDocumentPageController;
use Domain\Documents\Http\Controllers\RecoverDocumentPageController;
use Domain\Documents\Http\Controllers\SaveDraftPageController;
use Domain\Documents\Http\Controllers\SettleDocumentPageController;
use Domain\Documents\Http\Controllers\SettleReportPageController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'journal.user', 'journal.domain:Documents'])->group(function (): void {
    Route::get('documents', [DocumentsController::class, 'index'])
        ->name('documents.library')
        ->defaults(DeclaredPages::PAGE_MARK, true);

    Route::get('documents/docs/{document}', [DocumentsController::class, 'document'])
        ->name('documents.document')
        ->defaults(DeclaredPages::PAGE_MARK, true);

    // Each tab of a document or report beside its text has its own address.
    Route::get('documents/docs/{document}/{tab}', [DocumentsController::class, 'document'])
        ->name('documents.document-tab')
        ->whereIn('tab', ['history', 'links', 'details'])
        ->defaults(DeclaredPages::PAGE_MARK, true);

    Route::get('documents/reports/{report}/{tab}', [DocumentsController::class, 'report'])
        ->name('documents.report-tab')
        ->whereIn('tab', ['links', 'details'])
        ->defaults(DeclaredPages::PAGE_MARK, true);

    Route::get('documents/docs/{document}/revisions/{revision}', [DocumentsController::class, 'revision'])
        ->name('documents.revision')
        ->defaults(DeclaredPages::PAGE_MARK, true);

    Route::get('documents/reports/{report}', [DocumentsController::class, 'report'])
        ->name('documents.report')
        ->defaults(DeclaredPages::PAGE_MARK, true);

    Route::post('documents/docs', CreateDocumentPageController::class)
        ->name('documents.create-document');

    Route::post('documents/reports', CreateReportPageController::class)
        ->name('documents.create-report');

    Route::post('documents/docs/{document}/open', OpenDocumentPageController::class)
        ->name('documents.open-document');

    Route::post('documents/docs/{document}/save', SaveDraftPageController::class)
        ->name('documents.save-draft');

    Route::post('documents/docs/{document}/close', CloseDraftPageController::class)
        ->name('documents.close-draft');

    Route::post('documents/docs/{document}/settle', SettleDocumentPageController::class)
        ->name('documents.settle-document');

    Route::post('documents/docs/{document}/recover', RecoverDocumentPageController::class)
        ->name('documents.recover-draft');

    Route::post('documents/docs/{document}/feedback', AskDocumentFeedbackPageController::class)
        ->name('documents.ask-feedback');

    Route::post('documents/reports/{report}/settle', SettleReportPageController::class)
        ->name('documents.settle-report');
});
