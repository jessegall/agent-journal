<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Connections\Integrations\Commands\StopTunnel\StopTunnelCommand;
use App\Http\Requests\Settings\SettingsGroupRequest;
use App\Http\Responses\PageActionAnswers;
use Illuminate\Http\RedirectResponse;

/**
 * Stops the tunnel from its settings page and returns to it.
 */
final readonly class StopTunnelPageController
{
    #[Dispatches(StopTunnelCommand::class)]
    public function __invoke(
        SettingsGroupRequest $request,
        CommandBus $commands,
        PageActionAnswers $answers,
    ): RedirectResponse {
        $commands->run(new StopTunnelCommand($request->expectedRevision()));

        return $answers->back();
    }
}
