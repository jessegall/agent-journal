<?php

declare(strict_types=1);

use Domain\Projects\Http\Controllers\CreateProjectController;
use Domain\Projects\Http\Pages\ProjectShowPage;
use Domain\Projects\Http\Pages\ProjectsIndexPage;
use Illuminate\Support\Facades\Route;

Route::page('/projects', ProjectsIndexPage::class)->name('projects.index');
Route::page('/projects/{project}', ProjectShowPage::class)->name('projects.show');
Route::post('/projects', CreateProjectController::class)->name('projects.store');
