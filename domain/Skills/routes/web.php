<?php

declare(strict_types=1);

use Domain\Skills\Http\Controllers\UpdateSkillController;
use Domain\Skills\Http\Pages\SkillShowPage;
use Domain\Skills\Http\Pages\SkillsIndexPage;
use Illuminate\Support\Facades\Route;

Route::page('/skills', SkillsIndexPage::class)->name('skills.index');
Route::page('/skills/{skill}', SkillShowPage::class)->name('skills.show');
Route::post('/skills/{skill}', UpdateSkillController::class)->name('skills.update');
