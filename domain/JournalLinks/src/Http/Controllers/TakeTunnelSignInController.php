<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Http\Controllers;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\SignIns\SignInAnswerReader;
use App\Http\Responses\MachineLoginResponder;
use Domain\JournalLinks\Commands\SignInToTunnel\SignInToTunnelCommand;
use Domain\JournalLinks\Http\Requests\TunnelLineSignInRequest;
use Domain\JournalLinks\Tunnels\TunnelFinder;
use Illuminate\Http\Response;

/**
 * Signs in to the service of a tunnel with what the script found on a machine, as the user who got the line.
 */
final readonly class TakeTunnelSignInController
{
    public function __construct(
        private CommandBus $commands,
        private SignInAnswerReader $answers,
        private MachineLoginResponder $responses,
        private TunnelFinder $services,
    ) {}

    /**
     * Has the service take the key, and keeps it for the tunnel.
     */
    public function __invoke(TunnelLineSignInRequest $request): Response
    {
        $service = $this->services->withLine($request->tunnel()->provider);
        $answers = $this->answers->readFromMachine($service, $request->key(), $request->details());

        $signIn = $service->signIn($answers)->takenOver();

        $this->commands->dispatch(new SignInToTunnelCommand($service->key(), $signIn));

        return $this->responses->taken();
    }
}
