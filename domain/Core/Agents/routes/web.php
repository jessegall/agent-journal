<?php

declare(strict_types=1);

use App\Http\Middleware\RecordSetupStep;
use Domain\Core\Agents\Http\Pages\AccountShowPage;
use Domain\Core\Agents\Http\Pages\AccountsIndexPage;
use Domain\Core\Agents\Http\Pages\AgentShowPage;
use Domain\Core\Agents\Http\Pages\AgentsIndexPage;
use Domain\Core\Agents\Http\Pages\Setups\AccountsSetupPage;
use Illuminate\Support\Facades\Route;

Route::page('/agents', AgentsIndexPage::class)->name('agents.index');
Route::page('/agents/{agent}', AgentShowPage::class)->name('agents.show');
Route::page('/accounts', AccountsIndexPage::class)->name('accounts.index');
Route::page('/accounts/{account}', AccountShowPage::class)->name('accounts.show');
Route::page('/setup/accounts', AccountsSetupPage::class)->middleware(RecordSetupStep::class)->name('setup.accounts');
