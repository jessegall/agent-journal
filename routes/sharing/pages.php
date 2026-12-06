<?php

declare(strict_types=1);

use App\Http\Controllers\Sharing\ApproveShareRequestController;
use App\Http\Controllers\Sharing\ConfigureShareGatewayController;
use App\Http\Controllers\Sharing\CreateShareController;
use App\Http\Controllers\Sharing\DisableShareGatewayController;
use App\Http\Controllers\Sharing\MakeShareGatewayDefaultController;
use App\Http\Controllers\Sharing\RefreshShareScopeController;
use App\Http\Controllers\Sharing\RetryShareController;
use App\Http\Controllers\Sharing\RevealShareLinkController;
use App\Http\Controllers\Sharing\RevokeShareController;
use App\Http\Controllers\Sharing\SharePreviewController;
use App\Http\Controllers\Sharing\SharingPagesController;
use App\Http\Navigation\DeclaredPageCatalogue;
use App\Http\Sharing\SharingOwnerCheck;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'journal.user'])->group(function (): void {
    Route::get('sharing', [SharingPagesController::class, 'shares'])
        ->name('sharing.shares')
        ->middleware('journal.check:'.SharingOwnerCheck::class)
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);
    Route::get('sharing/shares/{share}', [SharingPagesController::class, 'share'])
        ->name('sharing.share')
        ->middleware('journal.check:'.SharingOwnerCheck::class)
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);
    Route::get('sharing/shares/{share}/audit', [SharingPagesController::class, 'shareAudit'])
        ->name('sharing.share-audit')
        ->middleware('journal.check:'.SharingOwnerCheck::class)
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);
    Route::get('sharing/gateways', [SharingPagesController::class, 'gateways'])
        ->name('sharing.gateways')
        ->middleware('journal.check:'.SharingOwnerCheck::class)
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);
    Route::get('sharing/{reference}', [SharingPagesController::class, 'preview'])
        ->name('sharing.share-preview')
        ->middleware('journal.check:'.SharingOwnerCheck::class)
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);
    Route::post('sharing/shares/{share}/link', RevealShareLinkController::class)
        ->name('sharing.reveal-share-link')
        ->middleware('journal.check:'.SharingOwnerCheck::class);
    Route::post('sharing/shares/{share}/retry', RetryShareController::class)
        ->name('sharing.retry-share')
        ->middleware('journal.check:'.SharingOwnerCheck::class);
    Route::delete('sharing/shares/{share}', RevokeShareController::class)
        ->name('sharing.revoke-share')
        ->middleware('journal.check:'.SharingOwnerCheck::class);
    Route::post('sharing/gateways', ConfigureShareGatewayController::class)
        ->name('sharing.configure-share-gateway')
        ->middleware('journal.check:'.SharingOwnerCheck::class);
    Route::post('sharing/gateways/{configuration}/default', MakeShareGatewayDefaultController::class)
        ->name('sharing.make-share-gateway-default')
        ->middleware('journal.check:'.SharingOwnerCheck::class);
    Route::delete('sharing/gateways/{configuration}', DisableShareGatewayController::class)
        ->name('sharing.disable-share-gateway')
        ->middleware('journal.check:'.SharingOwnerCheck::class);
    Route::post('sharing/{reference}/previews', SharePreviewController::class)
        ->name('sharing.save-share-preview')
        ->middleware('journal.check:'.SharingOwnerCheck::class);
    Route::post('sharing/{reference}/shares', CreateShareController::class)
        ->name('sharing.create-share')
        ->middleware('journal.check:'.SharingOwnerCheck::class);
    Route::post('sharing/shares/{share}/approval', ApproveShareRequestController::class)
        ->name('sharing.approve-share-request')
        ->middleware('journal.check:'.SharingOwnerCheck::class);
    Route::post('sharing/shares/{share}/scope', RefreshShareScopeController::class)
        ->name('sharing.refresh-share-scope')
        ->middleware('journal.check:'.SharingOwnerCheck::class);
});
