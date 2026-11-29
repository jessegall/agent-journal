<?php

declare(strict_types=1);

namespace App\Http\Controllers\Connections\Integrations;

use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Connections\Integrations\Commands\StartIntegration\StartIntegrationCommand;
use App\Http\Requests\Connections\StartIntegrationRequest;
use App\Http\Responses\PageActionAnswers;
use Illuminate\Http\RedirectResponse;

/**
 * Starts a Connect and returns with the address of its first browser step flashed, which the page opens.
 */
final readonly class StartIntegrationController
{
    public const string HANDOFF = 'integrationHandoff';

    #[Dispatches(StartIntegrationCommand::class)]
    public function __invoke(
        string $provider,
        StartIntegrationRequest $request,
        CommandBus $commands,
        PageActionAnswers $answers,
    ): RedirectResponse {
        return $answers->backWith(self::HANDOFF, $commands->run($request->command($provider)));
    }
}
