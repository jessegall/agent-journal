<?php

declare(strict_types=1);

use Domain\Plans\Http\Pages\PlanShowPage;
use Domain\Plans\Http\Pages\PlansIndexPage;
use Illuminate\Support\Facades\Route;

Route::get('/plans', PlansIndexPage::class)->name('plans.index');
Route::get('/plans/{plan}', PlanShowPage::class)->name('plans.show');
