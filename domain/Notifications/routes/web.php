<?php

declare(strict_types=1);

use Domain\Notifications\Http\Pages\NotificationShowPage;
use Domain\Notifications\Http\Pages\NotificationsIndexPage;
use Illuminate\Support\Facades\Route;

Route::get('/notifications', NotificationsIndexPage::class)->name('notifications.index');
Route::get('/notifications/{notification}', NotificationShowPage::class)->name('notifications.show');
