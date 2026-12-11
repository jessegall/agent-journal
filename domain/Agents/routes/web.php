<?php

declare(strict_types=1);

use Domain\Agents\Http\Pages\AccountsIndexPage;
use Domain\Agents\Http\Pages\AgentShowPage;
use Domain\Agents\Http\Pages\AgentsIndexPage;
use Illuminate\Support\Facades\Route;

Route::page('/agents', AgentsIndexPage::class)->name('agents.index');
Route::page('/agents/{agent}', AgentShowPage::class)->name('agents.show');
Route::page('/accounts', AccountsIndexPage::class)->name('accounts.index');
