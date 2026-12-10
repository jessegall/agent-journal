<?php

declare(strict_types=1);

namespace App\Http\Controllers\Sharing;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Requests\Sharing\GatewayActionRequest;
use App\Http\Responses\PageActionResponder;
use App\Sharing\Commands\MakeShareGatewayDefault\MakeShareGatewayDefaultCommand;
use Illuminate\Http\RedirectResponse;

/**
 * Makes the gateway revision the owner picked the default, once the gateway is ready, and returns to the page.
 *
 * @deprecated
 */
final readonly class MakeShareGatewayDefaultController
{
    #[DispatchesCommand(MakeShareGatewayDefaultCommand::class)]
    public function __invoke(
        GatewayActionRequest $request,
        CommandBus $commands,
        PageActionResponder $responses,
    ): RedirectResponse {
        $commands->run(new MakeShareGatewayDefaultCommand($request->configurationId(), $request->requestKey()));

        return $responses->back();
    }
}
