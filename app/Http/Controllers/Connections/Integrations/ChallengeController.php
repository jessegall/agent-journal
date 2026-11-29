<?php

declare(strict_types=1);

namespace App\Http\Controllers\Connections\Integrations;

use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Connections\Exceptions\IntegrationAttemptRefused;
use App\Connections\Integrations\Commands\PassIntegrationChallenge\PassIntegrationChallengeCommand;
use App\Http\Middleware\Connections\SecureCallbackResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * The owner's signed-in tab confirms it started the attempt the callback origin handed back, then sends the browser
 * on to the callback origin's continue step.
 */
final readonly class ChallengeController
{
    #[Dispatches(PassIntegrationChallengeCommand::class)]
    public function __invoke(string $code, CommandBus $commands): Response
    {
        try {
            return redirect()->away($commands->run(new PassIntegrationChallengeCommand($code)));
        } catch (IntegrationAttemptRefused) {
            return SecureCallbackResponse::notFound();
        }
    }
}
