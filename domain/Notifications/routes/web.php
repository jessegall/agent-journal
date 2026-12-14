<?php

declare(strict_types=1);

use Domain\Notifications\Http\Controllers\UpdateUnreadNotificationsController;
use Illuminate\Support\Facades\Route;

Route::post('/notifications/unread', UpdateUnreadNotificationsController::class)->name('notifications.unread.update');
