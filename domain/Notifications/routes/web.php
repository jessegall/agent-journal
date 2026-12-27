<?php

declare(strict_types=1);

use Domain\Notifications\Http\Controllers\UpdateNotificationController;
use Domain\Notifications\Http\Controllers\UpdateUnreadNotificationsController;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

Route::post('/notifications/unread', UpdateUnreadNotificationsController::class)->name('notifications.unread.update');
Route::post('/actions/UpdateNotificationCommand/{target}', UpdateNotificationController::class)
    ->missing(static fn () => throw new NotFoundHttpException());
