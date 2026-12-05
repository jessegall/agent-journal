<?php

declare(strict_types=1);

namespace App\Http\Controllers\Sharing;

use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Http\Requests\Sharing\ConfigureShareGatewayRequest;
use App\Http\Responses\PageActionResponses;
use App\Sharing\Commands\ConfigureShareGateway\ConfigureShareGatewayCommand;
use App\Sharing\Support\Gateways\GatewaySecrets;
use Illuminate\Http\RedirectResponse;

/**
 * Keeps the secrets the owner typed in the credential store, then writes the gateway's next settings revision through
 * the bus with their names only, and returns to the gateway page.
 */
final readonly class ConfigureShareGatewayController
{
    #[Dispatches(ConfigureShareGatewayCommand::class)]
    public function __invoke(
        ConfigureShareGatewayRequest $request,
        GatewaySecrets $secrets,
        CommandBus $commands,
        PageActionResponses $responses,
    ): RedirectResponse {
        $secrets->storeTyped(...$request->typedSecrets());
        $commands->run($request->command());

        return $responses->back();
    }
}
