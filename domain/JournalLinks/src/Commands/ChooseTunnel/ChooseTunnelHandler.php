<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Commands\ChooseTunnel;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\JournalLinks\Models\JournalTunnel;
use Domain\JournalLinks\Tunnels\TunnelFinder;

#[Handles(ChooseTunnelCommand::class)]
final readonly class ChooseTunnelHandler extends CommandHandler
{
    public function __construct(private TunnelFinder $services) {}

    /**
     * Closes the tunnel of another service and chooses the one of this service.
     */
    public function handle(ChooseTunnelCommand $command): JournalTunnel
    {
        $service = $this->services->get($command->provider);

        foreach (JournalTunnel::query()->chosen()->get() as $chosen) {
            if ($chosen->provider !== $service->key()) {
                $chosen->giveUpPlace();
            }
        }

        $tunnel = JournalTunnel::of($service->key());

        $tunnel->choose();

        return $tunnel;
    }
}
