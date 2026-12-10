<?php

declare(strict_types=1);

use Domain\Projects\Http\Pages\ProjectShowPage;
use Domain\Projects\Http\Pages\ProjectsIndexPage;
use Illuminate\Support\Facades\Route;

Route::get('/projects', ProjectsIndexPage::class)->name('projects.index');
Route::get('/projects/{project}', ProjectShowPage::class)->name('projects.show');
