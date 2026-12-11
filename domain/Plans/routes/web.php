<?php

declare(strict_types=1);

use Domain\Plans\Http\Controllers\UpdatePlanStatusController;
use Domain\Plans\Http\Pages\PlanShowPage;
use Domain\Plans\Http\Pages\PlansIndexPage;
use Illuminate\Support\Facades\Route;

Route::page('/plans', PlansIndexPage::class)->name('plans.index');
Route::page('/plans/{plan}', PlanShowPage::class)->name('plans.show');
Route::post('/plans/{plan}/status', UpdatePlanStatusController::class)->name('plans.status');
