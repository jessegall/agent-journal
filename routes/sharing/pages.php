<?php

declare(strict_types=1);

use App\Deprecated\Http\Controllers\Sharing\ApproveShareRequestController;
use App\Deprecated\Http\Controllers\Sharing\ConfigureShareGatewayController;
use App\Deprecated\Http\Controllers\Sharing\CreateShareController;
use App\Deprecated\Http\Controllers\Sharing\DisableShareGatewayController;
use App\Deprecated\Http\Controllers\Sharing\MakeShareGatewayDefaultController;
use App\Deprecated\Http\Controllers\Sharing\RefreshShareScopeController;
use App\Deprecated\Http\Controllers\Sharing\RetryShareController;
use App\Deprecated\Http\Controllers\Sharing\RevealShareLinkController;
use App\Deprecated\Http\Controllers\Sharing\RevokeShareController;
use App\Deprecated\Http\Controllers\Sharing\SharePreviewController;
use App\Deprecated\Http\Controllers\Sharing\SharingPagesController;
use App\Deprecated\Http\Navigation\DeclaredPageCatalogue;
use App\Deprecated\Sharing\Models\Share;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'journal.user'])->group(function (): void {
    Route::get('sharing', [SharingPagesController::class, 'shares'])
        ->name('sharing.shares')
        ->middleware('can:editShares,'.Share::class)
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);
    Route::get('sharing/shares/{share}', [SharingPagesController::class, 'share'])
        ->name('sharing.share')
        ->middleware('can:editShares,'.Share::class)
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);
    Route::get('sharing/shares/{share}/audit', [SharingPagesController::class, 'shareAudit'])
        ->name('sharing.share-audit')
        ->middleware('can:editShares,'.Share::class)
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);
    Route::get('sharing/gateways', [SharingPagesController::class, 'gateways'])
        ->name('sharing.gateways')
        ->middleware('can:editShares,'.Share::class)
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);
    Route::get('sharing/{reference}', [SharingPagesController::class, 'preview'])
        ->name('sharing.share-preview')
        ->middleware('can:editShares,'.Share::class)
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);
    Route::post('sharing/shares/{share}/link', RevealShareLinkController::class)
        ->name('sharing.reveal-share-link')
        ->middleware('can:editShares,'.Share::class);
    Route::post('sharing/shares/{share}/retry', RetryShareController::class)
        ->name('sharing.retry-share')
        ->middleware('can:editShares,'.Share::class);
    Route::delete('sharing/shares/{share}', RevokeShareController::class)
        ->name('sharing.revoke-share')
        ->middleware('can:editShares,'.Share::class);
    Route::post('sharing/gateways', ConfigureShareGatewayController::class)
        ->name('sharing.configure-share-gateway')
        ->middleware('can:editShares,'.Share::class);
    Route::post('sharing/gateways/{configuration}/default', MakeShareGatewayDefaultController::class)
        ->name('sharing.make-share-gateway-default')
        ->middleware('can:editShares,'.Share::class);
    Route::delete('sharing/gateways/{configuration}', DisableShareGatewayController::class)
        ->name('sharing.disable-share-gateway')
        ->middleware('can:editShares,'.Share::class);
    Route::post('sharing/{reference}/previews', SharePreviewController::class)
        ->name('sharing.save-share-preview')
        ->middleware('can:editShares,'.Share::class);
    Route::post('sharing/{reference}/shares', CreateShareController::class)
        ->name('sharing.create-share')
        ->middleware('can:editShares,'.Share::class);
    Route::post('sharing/shares/{share}/approval', ApproveShareRequestController::class)
        ->name('sharing.approve-share-request')
        ->middleware('can:editShares,'.Share::class);
    Route::post('sharing/shares/{share}/scope', RefreshShareScopeController::class)
        ->name('sharing.refresh-share-scope')
        ->middleware('can:editShares,'.Share::class);
});
