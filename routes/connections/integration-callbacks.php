<?php

declare(strict_types=1);

use App\Connections\Integrations\CallbackAddress;
use App\Http\Controllers\Connections\Callbacks\ContinueCallbackController;
use App\Http\Controllers\Connections\Callbacks\HandoffCallbackController;
use App\Http\Controllers\Connections\Callbacks\ProviderReturnController;
use Illuminate\Support\Facades\Route;

// The only addresses the callback listener answers: the browser handoff, its continue step and a provider's return.
Route::get(CallbackAddress::PREFIX.'/handoff/{ticket}', HandoffCallbackController::class)
    ->where('ticket', '[A-Za-z0-9_-]{43}');

Route::get(CallbackAddress::PREFIX.'/continue/{ticket}', ContinueCallbackController::class)
    ->where('ticket', '[A-Za-z0-9_-]{43}');

Route::get(CallbackAddress::PREFIX.'/{module}/{stage}', ProviderReturnController::class)
    ->where('module', '[a-z]+(-[a-z]+)*')
    ->where('stage', implode('|', CallbackAddress::STAGES));
