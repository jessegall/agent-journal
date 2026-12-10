<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers\Sharing;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Http\Requests\Sharing\ConfigureShareGatewayRequest;
use App\Deprecated\Http\Responses\PageActionResponder;
use App\Deprecated\Sharing\Commands\ConfigureShareGateway\ConfigureShareGatewayCommand;
use App\Deprecated\Sharing\Support\Gateways\GatewaySecretStore;
use Illuminate\Http\RedirectResponse;

/**
 * Keeps the secrets the owner typed in the credential store, then writes the gateway's next settings revision through
 * the bus with their names only, and returns to the gateway page.
 *
 * @deprecated
 */
final readonly class ConfigureShareGatewayController
{
    #[DispatchesCommand(ConfigureShareGatewayCommand::class)]
    public function __invoke(
        ConfigureShareGatewayRequest $request,
        GatewaySecretStore $secrets,
        CommandBus $commands,
        PageActionResponder $responses,
    ): RedirectResponse {
        $secrets->storeTyped(...$request->typedSecrets());
        $commands->run($request->command());

        return $responses->back();
    }
}
