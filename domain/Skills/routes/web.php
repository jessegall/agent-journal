<?php

declare(strict_types=1);

use Domain\Skills\Http\Pages\SkillShowPage;
use Domain\Skills\Http\Pages\SkillsIndexPage;
use Illuminate\Support\Facades\Route;

Route::get('/skills', SkillsIndexPage::class)->name('skills.index');
Route::get('/skills/{skill}', SkillShowPage::class)->name('skills.show');
