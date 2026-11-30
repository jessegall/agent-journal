<?php

declare(strict_types=1);

namespace App\Http\Controllers\Connections\Callbacks;

use App\Accounts\Enums\CommandEntry;
use App\Bus\Attributes\Dispatches;
use App\Bus\JournalCommands;
use App\Connections\Exceptions\IntegrationAttemptRefused;
use App\Connections\Integrations\Commands\ReceiveIntegrationReturn\ReceiveIntegrationReturnCommand;
use App\Connections\Integrations\Enums\AttemptPhase;
use App\Connections\Integrations\Values\AttemptCookie;
use App\Connections\Integrations\Values\ProviderAnswer;
use App\Http\Middleware\Connections\SecureCallbackResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A provider sending the browser back after registration or authorization. The answer is a fixed page with no
 * provider value and no outside asset; the owner's own tab shows the result. An unknown or mismatched return is not
 * found and spends nothing.
 */
final readonly class ProviderReturnController
{
    private const array PAGES = [
        AttemptPhase::AwaitingConfirmation->value => 'Connected. Go back to the journal to confirm the account.',
        AttemptPhase::Refused->value => 'Access was not granted. You can close this tab.',
    ];

    private const string OTHER_PHASE_TEXT = 'The connection could not be completed. Go back to the journal for the reason.';

    #[Dispatches(ReceiveIntegrationReturnCommand::class)]
    public function __invoke(string $module, string $stage, Request $request, JournalCommands $dispatchers): Response
    {
        $query = $request->query;
        $answer = new ProviderAnswer($query->getString('state'), $query->getString('code'), $query->getString('error'));
        $cookies = AttemptCookie::listOf($request->cookies->all());
        $command = new ReceiveIntegrationReturnCommand($module, $stage, $answer, $cookies);

        try {
            $phase = $dispatchers->runAsJournal(CommandEntry::IntegrationCallback, 'integration callback', $command);
        } catch (IntegrationAttemptRefused) {
            return SecureCallbackResponse::notFound();
        }

        return SecureCallbackResponse::page(self::PAGES[$phase->value] ?? self::OTHER_PHASE_TEXT);
    }
}
