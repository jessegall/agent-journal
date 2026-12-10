<?php

declare(strict_types=1);

use Domain\Rules\Http\Pages\RuleShowPage;
use Domain\Rules\Http\Pages\RulesIndexPage;
use Illuminate\Support\Facades\Route;

Route::get('/rules', RulesIndexPage::class)->name('rules.index');
Route::get('/rules/{rule}', RuleShowPage::class)->name('rules.show');
