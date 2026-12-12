<?php

declare(strict_types=1);

use Domain\Rules\Http\Pages\RuleShowPage;
use Domain\Rules\Http\Pages\RulesIndexPage;
use Illuminate\Support\Facades\Route;

Route::page('/rules', RulesIndexPage::class)->name('rules.index');
Route::page('/rules/{rule}', RuleShowPage::class)->name('rules.show');
