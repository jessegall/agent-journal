<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Commands\CancelTunnelLine;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\JournalLinks\Models\JournalTunnel;

#[Handles(CancelTunnelLineCommand::class)]
final readonly class CancelTunnelLineHandler extends CommandHandler
{
    /**
     * Stops waiting for the machine; nothing for a service that was never used.
     */
    public function handle(CancelTunnelLineCommand $command): void
    {
        foreach (JournalTunnel::query()->forProvider($command->provider)->option() as $tunnel) {
            $tunnel->stopWaitingForMachine();
        }
    }
}
