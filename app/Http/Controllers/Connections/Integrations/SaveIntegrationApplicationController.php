<?php

declare(strict_types=1);

namespace App\Http\Controllers\Connections\Integrations;

use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Connections\Integrations\Commands\SaveIntegrationApplication\SaveIntegrationApplicationCommand;
use App\Connections\Integrations\IntegrationSecrets;
use App\Http\Requests\Connections\SaveIntegrationApplicationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;

/**
 * Seals the client secret the owner set up under a new server-made reference, then registers the application with it;
 * the command only ever sees the reference.
 */
final readonly class SaveIntegrationApplicationController
{
    #[Dispatches(SaveIntegrationApplicationCommand::class)]
    public function __invoke(
        string $application,
        SaveIntegrationApplicationRequest $request,
        IntegrationSecrets $secrets,
        CommandBus $commands,
    ): RedirectResponse {
        $reference = 'client-'.strtolower((string) Str::ulid());
        $secrets->stageValue($reference, $application, $request->clientSecret());
        $commands->run(new SaveIntegrationApplicationCommand($application, $request->clientId(), $reference));

        return back();
    }
}
