<?php

declare(strict_types=1);

use App\Http\Controllers\Api\CancelProjectCommandController;
use App\Http\Controllers\Api\ReadProjectCommandStatusController;
use App\Http\Controllers\Api\RunProjectCommandController;
use App\Http\Controllers\ApproveDeviceGrantController;
use App\Http\Controllers\AssignBindingEnvironmentController;
use App\Http\Controllers\Connections\Integrations\CancelIntegrationController;
use App\Http\Controllers\Connections\Integrations\ChallengeController;
use App\Http\Controllers\Connections\Integrations\ConfirmIntegrationController;
use App\Http\Controllers\Connections\Integrations\ContinueIntegrationController;
use App\Http\Controllers\Connections\Integrations\DisconnectIntegrationController;
use App\Http\Controllers\Connections\Integrations\ReconnectIntegrationController;
use App\Http\Controllers\Connections\Integrations\RetryIntegrationController;
use App\Http\Controllers\Connections\Integrations\SaveIntegrationApplicationController;
use App\Http\Controllers\Connections\Integrations\StartIntegrationController;
use App\Http\Controllers\DeviceCommandController;
use App\Http\Controllers\ImportPrivateProjectController;
use App\Http\Controllers\ImportProjectController;
use App\Http\Controllers\InstallScriptController;
use App\Http\Controllers\IssueProjectInvitationController;
use App\Http\Controllers\RedeemProjectInvitationController;
use App\Http\Controllers\RetryProjectImportController;
use App\Http\Controllers\RevokeDeviceGrantController;
use App\Http\Controllers\RevokeProjectBindingController;
use App\Http\Controllers\RevokeProjectBindingsController;
use App\Http\Controllers\RevokeProjectInvitationController;
use App\Http\Middleware\AuthenticateDeviceGrant;
use App\Projects\Enums\HostRouteRole;
use App\Support\ApiRegistrar;
use Illuminate\Container\Container;
use Illuminate\Support\Facades\Route;

// A connected project's relay speaks the remote-project protocol and needs no runtime to report it is present.

// journal status reads what the journal holds of the binding, signed like a report, and records nothing.




Route::get('/install/{invitationCode}', InstallScriptController::class)->name('connections.install');

Route::post('/api/project-connections/redeem', RedeemProjectInvitationController::class)
    ->middleware('throttle:10,1')
    ->name('connections.redeem');

// A connected machine's journal verbs, signed with the calling start's own token (the agent call envelope).
Route::middleware('journal.agent')->name('connections.commands.')->group(function (): void {
    $calls = Container::getInstance()->make(ApiRegistrar::class);
    $calls->register(RunProjectCommandController::class)->name('run');
    $calls->register(CancelProjectCommandController::class)->name('cancel');
    $calls->register(ReadProjectCommandStatusController::class)->name('status');
});

Route::post('/api/project-commands/device', DeviceCommandController::class)
    ->middleware(['throttle:60,1', AuthenticateDeviceGrant::class])
    ->name('connections.commands.device');



