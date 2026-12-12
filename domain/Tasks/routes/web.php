<?php

declare(strict_types=1);

use Domain\Tasks\Http\Pages\ActorTasksPage;
use Domain\Tasks\Http\Pages\TaskShowPage;
use Domain\Tasks\Http\Pages\TasksIndexPage;
use Illuminate\Support\Facades\Route;

Route::page('/tasks', TasksIndexPage::class)->name('tasks.index');
Route::page('/tasks/{task}', TaskShowPage::class)->name('tasks.show');
Route::page('/tasks/actors/{actor}', ActorTasksPage::class)->name('tasks.actor');
