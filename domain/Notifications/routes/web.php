<?php

declare(strict_types=1);

use Domain\Notifications\Http\Controllers\UpdateNotificationStatusController;
use Domain\Notifications\Http\Controllers\UpdateUnreadNotificationsController;
use Domain\Notifications\Http\Pages\NotificationShowPage;
use Domain\Notifications\Http\Pages\NotificationsIndexPage;
use Illuminate\Support\Facades\Route;

Route::page('/notifications', NotificationsIndexPage::class)->name('notifications.index');
Route::page('/notifications/{notification}', NotificationShowPage::class)->name('notifications.show');
Route::post('/notifications/{notification}/status', UpdateNotificationStatusController::class)->name('notifications.status');
Route::post('/notifications/unread', UpdateUnreadNotificationsController::class)->name('notifications.unread.update');
