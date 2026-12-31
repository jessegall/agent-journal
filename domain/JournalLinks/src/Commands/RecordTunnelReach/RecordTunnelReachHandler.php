<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Commands\RecordTunnelReach;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\JournalLinks\Models\JournalTunnel;

#[Handles(RecordTunnelReachCommand::class)]
final readonly class RecordTunnelReachHandler extends CommandHandler
{
    /**
     * Keeps what came back from the address.
     */
    public function handle(RecordTunnelReachCommand $command, JournalTunnel $tunnel): void
    {
        $tunnel->noteReach($command->data);
    }
}
