<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Connections\Integrations\Commands\StartTunnel\StartTunnelCommand;
use App\Http\Requests\Settings\SettingsGroupRequest;
use App\Http\Responses\PageActionAnswers;
use Illuminate\Http\RedirectResponse;

/**
 * Starts the tunnel from its settings page and returns to it.
 */
final readonly class StartTunnelPageController
{
    #[Dispatches(StartTunnelCommand::class)]
    public function __invoke(
        SettingsGroupRequest $request,
        CommandBus $commands,
        PageActionAnswers $answers,
    ): RedirectResponse {
        $commands->run(new StartTunnelCommand($request->expectedRevision()));

        return $answers->back();
    }
}
