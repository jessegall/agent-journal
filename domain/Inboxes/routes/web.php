<?php

declare(strict_types=1);

use Domain\Inboxes\Http\Pages\InboxesIndexPage;
use Domain\Inboxes\Http\Pages\InboxShowPage;
use Illuminate\Support\Facades\Route;

Route::get('/inboxes', InboxesIndexPage::class)->name('inboxes.index');
Route::get('/inboxes/{inbox}', InboxShowPage::class)->name('inboxes.show');
