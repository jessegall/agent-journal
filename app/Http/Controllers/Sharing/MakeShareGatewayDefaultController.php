<?php

declare(strict_types=1);

namespace App\Http\Controllers\Sharing;

use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Http\Requests\Sharing\GatewayActionRequest;
use App\Sharing\Commands\MakeShareGatewayDefault\MakeShareGatewayDefaultCommand;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Makes the gateway revision the owner picked the default, once the gateway is ready, and returns to the page.
 */
final readonly class MakeShareGatewayDefaultController
{
    #[Dispatches(MakeShareGatewayDefaultCommand::class)]
    public function __invoke(
        GatewayActionRequest $request,
        CommandBus $commands,
        Redirector $redirect,
    ): RedirectResponse {
        $commands->run(new MakeShareGatewayDefaultCommand($request->configurationId(), $request->requestKey()));

        return $redirect->back(303);
    }
}
