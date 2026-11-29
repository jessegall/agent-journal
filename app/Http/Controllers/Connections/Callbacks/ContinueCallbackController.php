<?php

declare(strict_types=1);

namespace App\Http\Controllers\Connections\Callbacks;

use App\Accounts\Enums\CommandEntry;
use App\Bus\Attributes\Dispatches;
use App\Bus\JournalCommands;
use App\Connections\Exceptions\IntegrationAttemptRefused;
use App\Connections\Integrations\Commands\PassIntegrationContinue\PassIntegrationContinueCommand;
use App\Connections\Integrations\Values\AttemptCookie;
use App\Http\Middleware\Connections\SecureCallbackResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The continue step on the callback origin: with the attempt's own cookie it opens the provider's consent; a spent
 * code or another browser's cookie is not found.
 */
final readonly class ContinueCallbackController
{
    #[Dispatches(PassIntegrationContinueCommand::class)]
    public function __invoke(string $code, Request $request, JournalCommands $dispatchers): Response
    {
        $command = new PassIntegrationContinueCommand($code, AttemptCookie::listOf($request->cookies->all()));

        try {
            $consent = $dispatchers->runAsJournal(CommandEntry::IntegrationCallback, 'integration callback', $command);

            return redirect()->away($consent);
        } catch (IntegrationAttemptRefused) {
            return SecureCallbackResponse::notFound();
        }
    }
}
