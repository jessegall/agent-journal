<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Commands\SwitchTunnelService;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\JournalLinks\Models\JournalTunnel;
use Domain\JournalLinks\Support\TunnelAddressDependents;
use Domain\JournalLinks\Tunnels\TunnelFinder;

#[Handles(SwitchTunnelServiceCommand::class)]
final readonly class SwitchTunnelServiceHandler extends CommandHandler
{
    public function __construct(private TunnelFinder $services, private TunnelAddressDependents $dependents) {}

    /**
     * Switches the service, whether it was used before or not.
     */
    public function handle(SwitchTunnelServiceCommand $command): void
    {
        $service = $this->services->get($command->provider);

        $tunnel = JournalTunnel::of($service->key());

        if ($command->isOn) {
            $tunnel->switchServiceOn();

            return;
        }

        $isChosen = $tunnel->is_chosen;

        $tunnel->switchServiceOff();

        if ($isChosen) {
            $this->dependents->end();
        }
    }
}
