<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Controllers;

use Domain\Terminals\Http\Requests\CheckMachineNetworkRequest;
use Domain\Terminals\Support\MachineNetwork;
use Illuminate\Http\Response;

/**
 * Closes the network front door as soon as the owner turns it off.
 */
final readonly class CheckMachineNetworkController
{
    public function __construct(private MachineNetwork $network) {}

    /**
     * Lets a machine request through the separate HTTPS port only while it is on.
     */
    public function __invoke(CheckMachineNetworkRequest $request): Response
    {
        $status = $this->network->isOn() ? Response::HTTP_NO_CONTENT : Response::HTTP_NOT_FOUND;

        return new Response(status: $status);
    }
}
