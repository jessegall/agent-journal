<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Commands\CreateTunnelLine;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\JournalLinks\Models\JournalTunnel;
use Domain\JournalLinks\Tunnels\TunnelFinder;

#[Handles(CreateTunnelLineCommand::class)]
final readonly class CreateTunnelLineHandler extends CommandHandler
{
    public function __construct(private TunnelFinder $services) {}

    /**
     * Has the tunnel of the service wait for the machine; refused for a service that has no such line.
     */
    public function handle(CreateTunnelLineCommand $command, Actor $actor): void
    {
        $service = $this->services->getWithLine($command->provider);

        JournalTunnel::of($service->key())->waitForMachine($actor, $command->number);
    }
}
