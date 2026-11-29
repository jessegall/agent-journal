<?php

declare(strict_types=1);

namespace App\Http\Controllers\Connections\Integrations;

use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Connections\Integrations\Commands\ConfirmIntegration\ConfirmIntegrationCommand;
use App\Http\Responses\PageActionAnswers;
use Illuminate\Http\RedirectResponse;

/**
 * Confirms the verified account of the owner's Connect and returns with the account's id flashed.
 */
final readonly class ConfirmIntegrationController
{
    public const string ACCOUNT = 'integrationAccountId';

    #[Dispatches(ConfirmIntegrationCommand::class)]
    public function __invoke(string $attempt, CommandBus $commands, PageActionAnswers $answers): RedirectResponse
    {
        return $answers->backWith(self::ACCOUNT, $commands->run(new ConfirmIntegrationCommand($attempt)));
    }
}
