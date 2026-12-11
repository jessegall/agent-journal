<?php

declare(strict_types=1);

use Domain\Inboxes\Http\Controllers\CreateMessageController;
use Domain\Inboxes\Http\Controllers\DeleteInboxController;
use Domain\Inboxes\Http\Controllers\UpdateInboxController;
use Domain\Inboxes\Http\Pages\InboxesIndexPage;
use Domain\Inboxes\Http\Pages\InboxShowPage;
use Illuminate\Support\Facades\Route;

Route::page('/inboxes', InboxesIndexPage::class)->name('inboxes.index');
Route::page('/inboxes/{inbox}', InboxShowPage::class)->name('inboxes.show');
Route::post('/inboxes/{inbox}', UpdateInboxController::class)->name('inboxes.update');
Route::post('/inboxes/{inbox}/remove', DeleteInboxController::class)->name('inboxes.remove');
Route::post('/inboxes/{inbox}/messages', CreateMessageController::class)->name('inboxes.messages.store');
