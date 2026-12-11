<?php

declare(strict_types=1);

use Domain\Core\Inboxes\Http\Pages\InboxesIndexPage;
use Domain\Core\Inboxes\Http\Pages\InboxShowPage;
use Illuminate\Support\Facades\Route;

Route::page('/inboxes', InboxesIndexPage::class)->name('inboxes.index');
Route::page('/inboxes/{inbox}', InboxShowPage::class)->name('inboxes.show');
