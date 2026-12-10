<?php

declare(strict_types=1);

use Domain\Reminders\Http\Pages\ReminderShowPage;
use Domain\Reminders\Http\Pages\RemindersIndexPage;
use Illuminate\Support\Facades\Route;

Route::get('/reminders', RemindersIndexPage::class)->name('reminders.index');
Route::get('/reminders/{reminder}', ReminderShowPage::class)->name('reminders.show');
