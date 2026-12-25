<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\SignIns\MachineLogins;
use App\Http\Responses\MachineLoginResponder;
use Domain\JournalLinks\Commands\SignInToTunnel\SignInToTunnelCommand;
use Domain\JournalLinks\Http\Requests\TunnelLineSignInRequest;
use Domain\JournalLinks\Resources\JournalTunnelResource;
use Domain\JournalLinks\Tunnels\TunnelFinder;
use Illuminate\Http\Response;

/**
 * Signs in to the service of a tunnel with what the script found on a machine, as whoever got the line.
 */
final readonly class TakeTunnelSignInController
{
    public function __construct(
        private CommandBus $commands,
        private CurrentActor $current,
        private MachineLogins $logins,
        private MachineLoginResponder $responses,
        private TunnelFinder $services,
    ) {}

    /**
     * Has the service take the key, and keeps it for the tunnel.
     */
    public function __invoke(TunnelLineSignInRequest $request): Response
    {
        $tunnel = $request->tunnel();
        $service = $this->services->getWithLine($tunnel->provider);
        $answers = $this->logins->answersFrom($service, $request->key(), $request->details());

        $command = new SignInToTunnelCommand($service->key(), $service->signIn($answers)->takenOver());

        $this->current->actingAs(
            $tunnel->code_actor_id->get(),
            fn (): JournalTunnelResource => $this->commands->dispatch($command),
        );

        return $this->responses->taken();
    }
}
