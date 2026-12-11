<?php

declare(strict_types=1);

use Domain\Rules\Http\Controllers\CreateRuleController;
use Domain\Rules\Http\Controllers\DeleteRuleController;
use Domain\Rules\Http\Controllers\UpdateRuleStatusController;
use Domain\Rules\Http\Pages\RuleShowPage;
use Domain\Rules\Http\Pages\RulesIndexPage;
use Illuminate\Support\Facades\Route;

Route::page('/rules', RulesIndexPage::class)->name('rules.index');
Route::page('/rules/{rule}', RuleShowPage::class)->name('rules.show');
Route::post('/rules', CreateRuleController::class)->name('rules.store');
Route::post('/rules/{rule}/status', UpdateRuleStatusController::class)->name('rules.status');
Route::post('/rules/{rule}/remove', DeleteRuleController::class)->name('rules.remove');
