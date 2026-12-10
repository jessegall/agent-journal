<?php

declare(strict_types=1);

use Domain\Tasks\Http\Pages\TaskShowPage;
use Domain\Tasks\Http\Pages\TasksIndexPage;
use Illuminate\Support\Facades\Route;

Route::get('/tasks', TasksIndexPage::class)->name('tasks.index');
Route::get('/tasks/{task}', TaskShowPage::class)->name('tasks.show');
