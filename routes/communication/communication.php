<?php

declare(strict_types=1);

use App\Deprecated\Http\Controllers\Communication\MarkAllNotificationsReadController;
use App\Deprecated\Http\Controllers\Communication\MarkNotificationReadController;
use App\Deprecated\Http\Controllers\Communication\MarkTargetNotificationReadController;
use App\Deprecated\Http\Controllers\Communication\SendMessageController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'journal.user'])
    ->prefix('communication')
    ->name('communication.')
    ->group(function (): void {
        Route::post('send', SendMessageController::class)->name('send');
        Route::post('notifications/read', MarkNotificationReadController::class)->name('notifications.read');

        Route::post('notifications/read-all', MarkAllNotificationsReadController::class)
            ->name('notifications.read-all');

        Route::post('notifications/read-target', MarkTargetNotificationReadController::class)
            ->name('notifications.read-target');
    });
