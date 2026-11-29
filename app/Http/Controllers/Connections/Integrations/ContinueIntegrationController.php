<?php

declare(strict_types=1);

namespace App\Http\Controllers\Connections\Integrations;

use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Connections\Integrations\Commands\ContinueIntegration\ContinueIntegrationCommand;
use App\Http\Responses\PageActionAnswers;
use Illuminate\Http\RedirectResponse;

/**
 * Goes on with the owner's Connect and returns with the address of a fresh first browser step flashed.
 */
final readonly class ContinueIntegrationController
{
    #[Dispatches(ContinueIntegrationCommand::class)]
    public function __invoke(string $attempt, CommandBus $commands, PageActionAnswers $answers): RedirectResponse
    {
        $handoff = $commands->run(new ContinueIntegrationCommand($attempt));

        return $answers->backWith(StartIntegrationController::HANDOFF, $handoff);
    }
}
