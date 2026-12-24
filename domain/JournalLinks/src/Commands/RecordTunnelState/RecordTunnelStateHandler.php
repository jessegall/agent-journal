<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Commands\RecordTunnelState;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\JournalLinks\Dto\TunnelReading;
use Domain\JournalLinks\Models\JournalTunnel;

#[Handles(RecordTunnelStateCommand::class)]
final readonly class RecordTunnelStateHandler extends CommandHandler
{
    /**
     * Has the tunnel follow what its program printed.
     */
    public function handle(JournalTunnel $tunnel, TunnelReading $reading): JournalTunnel
    {
        $tunnel->follow($reading);

        return $tunnel;
    }
}
