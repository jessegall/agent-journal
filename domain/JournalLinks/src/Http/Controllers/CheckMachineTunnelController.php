<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Http\Controllers;

use Domain\JournalLinks\Http\Requests\CheckMachineTunnelRequest;
use Domain\JournalLinks\Support\MachineTunnel;
use Illuminate\Http\Response;

/**
 * Refuses machine traffic through the public tunnel while its switch is off.
 */
final readonly class CheckMachineTunnelController
{
    public function __construct(private MachineTunnel $machines) {}

    /**
     * Returns the current decision before the tunnel forwards a machine request.
     */
    public function __invoke(CheckMachineTunnelRequest $request): Response
    {
        $status = $this->machines->isOn() ? Response::HTTP_NO_CONTENT : Response::HTTP_NOT_FOUND;

        return new Response(status: $status);
    }
}
