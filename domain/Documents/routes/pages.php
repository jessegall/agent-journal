<?php

declare(strict_types=1);

use App\Http\Navigation\DeclaredPageCatalogue;
use Domain\Documents\Http\Controllers\CloseDraftPageController;
use Domain\Documents\Http\Controllers\CreateDocumentPageController;
use Domain\Documents\Http\Controllers\CreateReportPageController;
use Domain\Documents\Http\Controllers\DocumentPanelController;
use Domain\Documents\Http\Controllers\DocumentsController;
use Domain\Documents\Http\Controllers\OpenDocumentPageController;
use Domain\Documents\Http\Controllers\RecoverDocumentPageController;
use Domain\Documents\Http\Controllers\ReportPanelController;
use Domain\Documents\Http\Controllers\RequestDocumentFeedbackPageController;
use Domain\Documents\Http\Controllers\SaveDraftPageController;
use Domain\Documents\Http\Controllers\SettleDocumentPageController;
use Domain\Documents\Http\Controllers\SettleReportPageController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'journal.user', 'journal.domain:Documents'])->group(function (): void {
    Route::get('documents/{recordKey}/panel', DocumentPanelController::class)->name('documents.panel');

    Route::get('reports/{recordKey}/panel', ReportPanelController::class)->name('documents.report-panel');

    Route::get('documents', [DocumentsController::class, 'index'])
        ->name('documents.library')
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);

    Route::get('documents/docs/{document}', [DocumentsController::class, 'document'])
        ->name('documents.document')
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);

    // Each tab of a document or report beside its text has its own address.
    Route::get('documents/docs/{document}/history', [DocumentsController::class, 'documentHistory'])
        ->name('documents.document-history')
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);

    Route::get('documents/docs/{document}/links', [DocumentsController::class, 'documentLinks'])
        ->name('documents.document-links')
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);

    Route::get('documents/docs/{document}/details', [DocumentsController::class, 'documentDetails'])
        ->name('documents.document-details')
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);

    Route::get('documents/reports/{report}/links', [DocumentsController::class, 'reportLinks'])
        ->name('documents.report-links')
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);

    Route::get('documents/reports/{report}/details', [DocumentsController::class, 'reportDetails'])
        ->name('documents.report-details')
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);

    Route::get('documents/docs/{document}/revisions/{revision}', [DocumentsController::class, 'revision'])
        ->name('documents.revision')
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);

    Route::get('documents/reports/{report}', [DocumentsController::class, 'report'])
        ->name('documents.report')
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);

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

    Route::post('documents/docs/{document}/feedback', RequestDocumentFeedbackPageController::class)
        ->name('documents.request-feedback');

    Route::post('documents/reports/{report}/settle', SettleReportPageController::class)
        ->name('documents.settle-report');
});
