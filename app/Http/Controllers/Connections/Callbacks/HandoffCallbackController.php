<?php

declare(strict_types=1);

namespace App\Http\Controllers\Connections\Callbacks;

use App\Accounts\Enums\CommandEntry;
use App\Bus\Attributes\Dispatches;
use App\Bus\JournalCommands;
use App\Connections\Exceptions\IntegrationAttemptRefused;
use App\Connections\Integrations\Commands\PassIntegrationHandoff\PassIntegrationHandoffCommand;
use App\Http\Middleware\Connections\SecureCallbackResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * The browser handoff of a Connect to the callback origin: it spends the handoff code, gives this browser the
 * attempt's cookie and sends it back to the owner's tab; a spent or unknown code is not found.
 */
final readonly class HandoffCallbackController
{
    #[Dispatches(PassIntegrationHandoffCommand::class)]
    public function __invoke(string $code, JournalCommands $dispatchers): Response
    {
        $command = new PassIntegrationHandoffCommand($code);

        try {
            $step = $dispatchers->runAsJournal(CommandEntry::IntegrationCallback, 'integration callback', $command);
        } catch (IntegrationAttemptRefused) {
            return SecureCallbackResponse::notFound();
        }

        return redirect()->away($step->challengeAddress)->withCookie($step->cookie());
    }
}
