<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Http\Controllers;

use App\Engine\SignIns\Dto\MachineLogin;
use App\Http\Responses\MachineLoginResponder;
use Domain\JournalLinks\Http\Requests\TunnelLineShowRequest;
use Domain\JournalLinks\Tunnels\TunnelFinder;
use Illuminate\Http\Response;

/**
 * The script behind the line that takes a sign-in over from a machine.
 */
final readonly class ShowTunnelLineController
{
    public function __construct(
        private MachineLoginResponder $responses,
        private TunnelFinder $services,
    ) {}

    /**
     * Answers the script for the service whose tunnel waits with the code.
     */
    public function __invoke(TunnelLineShowRequest $request): Response
    {
        $tunnel = $request->tunnel();
        $service = $this->services->withLine($tunnel->provider);
        $address = route('journal-tunnels.line.sign-in');

        $login = new MachineLogin($service, $service->name(), $address, $request->code(), $tunnel->machine_number);

        return $this->responses->script($login);
    }
}
