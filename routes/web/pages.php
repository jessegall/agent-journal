<?php

declare(strict_types=1);

use App\Http\Controllers\Home\HomeController;
use App\Http\Controllers\Runtimes\CancelRuntimeRequestController;
use App\Http\Controllers\Runtimes\CancelScriptRuntimeRequestController;
use App\Http\Controllers\Runtimes\ResolveRuntimeRequestController;
use App\Http\Controllers\Runtimes\ResumeRuntimeController;
use App\Http\Controllers\Runtimes\ResumeScriptRuntimeRequestController;
use App\Http\Controllers\Runtimes\RetryRuntimeRequestController;
use App\Http\Controllers\Runtimes\RuntimesController;
use App\Http\Controllers\Runtimes\SendRuntimeRequestAgainController;
use App\Http\Controllers\Terminal\CancelPrivateEntryController;
use App\Http\Controllers\Terminal\CancelTerminalTakeController;
use App\Http\Controllers\Terminal\CheckTerminalScreenController;
use App\Http\Controllers\Terminal\ChooseTerminalDraftController;
use App\Http\Controllers\Terminal\CloseTerminalController;
use App\Http\Controllers\Terminal\OpenPrivateEntryController;
use App\Http\Controllers\Terminal\OpenTerminalController;
use App\Http\Controllers\Terminal\ReleaseTerminalControlController;
use App\Http\Controllers\Terminal\RenewTerminalControlController;
use App\Http\Controllers\Terminal\RenewTerminalController;
use App\Http\Controllers\Terminal\SendTerminalInputController;
use App\Http\Controllers\Terminal\SubmitPrivateInputController;
use App\Http\Controllers\Terminal\TakeTerminalControlController;
use App\Http\Controllers\Terminal\TerminalControlReceiptController;
use App\Http\Controllers\Terminal\TerminalFrameController;
use App\Http\Controllers\Terminal\TerminalPageController;
use App\Navigation\DeclaredPages;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'journal.user'])->group(function (): void {
    Route::get('/', HomeController::class)
        ->name('home')
        ->defaults(DeclaredPages::PAGE_MARK, true);
    Route::get('web/runtimes', RuntimesController::class)
        ->name('web.runtimes')
        ->defaults(DeclaredPages::PAGE_MARK, true);
    Route::get('web/agents/{agent}/terminal', TerminalPageController::class)
        ->name('web.terminal')
        ->defaults(DeclaredPages::PAGE_MARK, true);
    Route::post('web/runtimes/{session}/release-hold', ResumeRuntimeController::class)
        ->name('web.release-runtime-hold');
    Route::post('web/runtimes/requests/{driver_request}/retry', RetryRuntimeRequestController::class)
        ->name('web.retry-runtime-request');
    Route::post('web/runtimes/requests/{driver_request}/send-again', SendRuntimeRequestAgainController::class)
        ->name('web.send-runtime-request-again');
    Route::post('web/runtimes/requests/{driver_request}/cancel', CancelRuntimeRequestController::class)
        ->name('web.cancel-runtime-request');
    Route::post('web/runtimes/requests/{driver_request}/resolve', ResolveRuntimeRequestController::class)
        ->name('web.resolve-runtime-request');
    Route::post('web/runtimes/requests/{driver_request}/resume-script', ResumeScriptRuntimeRequestController::class)
        ->name('web.resume-runtime-script');
    Route::post('web/runtimes/requests/{driver_request}/cancel-script', CancelScriptRuntimeRequestController::class)
        ->name('web.cancel-runtime-script');
    Route::post('web/agents/{agent}/terminal/interests', OpenTerminalController::class)
        ->name('web.open-terminal-interest');
    Route::post('web/agents/{agent}/terminal/interests/renew', RenewTerminalController::class)
        ->name('web.renew-terminal-interest');
    Route::post('web/agents/{agent}/terminal/interests/close', CloseTerminalController::class)
        ->name('web.close-terminal-interest');
    Route::get('web/agents/{agent}/terminal/frame', TerminalFrameController::class)
        ->name('web.terminal-frame');
    Route::post('web/agents/{agent}/terminal/control/take', TakeTerminalControlController::class)
        ->name('web.take-terminal-control');
    Route::post('web/agents/{agent}/terminal/control/cancel', CancelTerminalTakeController::class)
        ->name('web.cancel-terminal-take');
    Route::post('web/agents/{agent}/terminal/control/renew', RenewTerminalControlController::class)
        ->name('web.renew-terminal-control');
    Route::post('web/agents/{agent}/terminal/control/release', ReleaseTerminalControlController::class)
        ->name('web.release-terminal-control');
    Route::post('web/agents/{agent}/terminal/control/input', SendTerminalInputController::class)
        ->name('web.send-terminal-input');
    Route::post('web/agents/{agent}/terminal/control/draft', ChooseTerminalDraftController::class)
        ->name('web.choose-terminal-draft');
    Route::post('web/agents/{agent}/terminal/control/check', CheckTerminalScreenController::class)
        ->name('web.check-terminal-screen');
    Route::post('web/agents/{agent}/terminal/private/open', OpenPrivateEntryController::class)
        ->name('web.open-private-entry');
    Route::post('web/agents/{agent}/terminal/private/submit', SubmitPrivateInputController::class)
        ->name('web.submit-private-input');
    Route::post('web/agents/{agent}/terminal/private/cancel', CancelPrivateEntryController::class)
        ->name('web.cancel-private-entry');
    Route::get('web/agents/{agent}/terminal/control', TerminalControlReceiptController::class)
        ->name('web.terminal-control');
});
