<?php

declare(strict_types=1);

namespace App\Http\Controllers\Connections\Integrations;

use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Connections\Integrations\Commands\RetryIntegration\RetryIntegrationCommand;
use Illuminate\Http\RedirectResponse;

/**
 * Brings the account's waiting remote cleanup forward and returns to the page.
 */
final readonly class RetryIntegrationController
{
    #[Dispatches(RetryIntegrationCommand::class)]
    public function __invoke(string $account, CommandBus $commands): RedirectResponse
    {
        $commands->run(new RetryIntegrationCommand($account));

        return back();
    }
}
