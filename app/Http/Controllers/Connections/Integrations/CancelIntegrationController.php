<?php

declare(strict_types=1);

namespace App\Http\Controllers\Connections\Integrations;

use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Connections\Integrations\Commands\CancelIntegration\CancelIntegrationCommand;
use Illuminate\Http\RedirectResponse;

/**
 * Cancels the owner's Connect and returns to the page.
 */
final readonly class CancelIntegrationController
{
    #[Dispatches(CancelIntegrationCommand::class)]
    public function __invoke(string $attempt, CommandBus $commands): RedirectResponse
    {
        $commands->run(new CancelIntegrationCommand($attempt));

        return back();
    }
}
