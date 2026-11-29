<?php

declare(strict_types=1);

namespace App\Http\Controllers\Connections\Integrations;

use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Connections\Integrations\Commands\ReconnectIntegration\ReconnectIntegrationCommand;
use App\Http\Requests\Connections\ReconnectIntegrationRequest;
use App\Http\Responses\PageActionAnswers;
use Illuminate\Http\RedirectResponse;

/**
 * Starts the account's reconnect and returns with the address of its first browser step flashed, which the page opens.
 */
final readonly class ReconnectIntegrationController
{
    #[Dispatches(ReconnectIntegrationCommand::class)]
    public function __invoke(
        string $account,
        ReconnectIntegrationRequest $request,
        CommandBus $commands,
        PageActionAnswers $answers,
    ): RedirectResponse {
        $handoff = $commands->run($request->command($account));

        return $answers->backWith(StartIntegrationController::HANDOFF, $handoff);
    }
}
