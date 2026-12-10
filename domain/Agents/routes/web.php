<?php

declare(strict_types=1);

use Domain\Agents\Http\Pages\AgentShowPage;
use Domain\Agents\Http\Pages\AgentsIndexPage;
use Illuminate\Support\Facades\Route;

Route::get('/agents', AgentsIndexPage::class)->name('agents.index');
Route::get('/agents/{agent}', AgentShowPage::class)->name('agents.show');
