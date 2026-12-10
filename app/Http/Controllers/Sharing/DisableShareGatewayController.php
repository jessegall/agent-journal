<?php

declare(strict_types=1);

namespace App\Http\Controllers\Sharing;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Requests\Sharing\GatewayActionRequest;
use App\Http\Responses\PageActionResponder;
use App\Sharing\Commands\DisableShareGateway\DisableShareGatewayCommand;
use Illuminate\Http\RedirectResponse;

/**
 * Disables a gateway revision through the bus, which revokes the shares it serves first, and returns to the gateway
 * page.
 *
 * @deprecated
 */
final readonly class DisableShareGatewayController
{
    #[DispatchesCommand(DisableShareGatewayCommand::class)]
    public function __invoke(
        GatewayActionRequest $request,
        CommandBus $commands,
        PageActionResponder $responses,
    ): RedirectResponse {
        $commands->run(new DisableShareGatewayCommand($request->configurationId(), $request->requestKey()));

        return $responses->back();
    }
}
