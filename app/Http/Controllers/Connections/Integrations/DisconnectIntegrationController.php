<?php

declare(strict_types=1);

namespace App\Http\Controllers\Connections\Integrations;

use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Connections\Integrations\Commands\DisconnectIntegration\DisconnectIntegrationCommand;
use App\Http\Requests\Connections\DisconnectIntegrationRequest;
use Illuminate\Http\RedirectResponse;

/**
 * Disconnects the owner's account and returns to the page, which shows its local and remote cleanup apart.
 */
final readonly class DisconnectIntegrationController
{
    #[Dispatches(DisconnectIntegrationCommand::class)]
    public function __invoke(
        string $account,
        DisconnectIntegrationRequest $request,
        CommandBus $commands,
    ): RedirectResponse {
        $commands->run($request->command($account));

        return back();
    }
}
