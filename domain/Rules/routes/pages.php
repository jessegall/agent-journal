<?php

declare(strict_types=1);

use App\Http\Navigation\DeclaredPageCatalogue;
use Domain\Rules\Http\Controllers\ApproveRuleController;
use Domain\Rules\Http\Controllers\DenyRuleController;
use Domain\Rules\Http\Controllers\RemoveRuleController;
use Domain\Rules\Http\Controllers\RulesController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'journal.user', 'journal.domain:Rules'])->group(function (): void {
    Route::get('rules', [RulesController::class, 'index'])
        ->name('rules.list')
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);

    Route::get('rules/{rule}', [RulesController::class, 'rule'])
        ->name('rules.rule')
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);

    Route::patch('rules/{rule}/approve', ApproveRuleController::class)
        ->name('rules.approve');

    Route::patch('rules/{rule}/deny', DenyRuleController::class)
        ->name('rules.deny');

    Route::delete('rules/{rule}', RemoveRuleController::class)
        ->name('rules.remove');
});
