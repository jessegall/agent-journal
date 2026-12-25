<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Commands\RecordTunnelState;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\JournalLinks\Commands\EndSharedChats\EndSharedChatsCommand;
use Domain\JournalLinks\Dto\TunnelReading;
use Domain\JournalLinks\Models\JournalTunnel;
use Generator;

#[Handles(RecordTunnelStateCommand::class)]
final readonly class RecordTunnelStateHandler extends CommandHandler
{
    /**
     * Has the tunnel follow what its program printed.
     *
     * @param  JournalTunnel  $tunnel
     * @param  TunnelReading  $reading
     * @return Generator<mixed, EndSharedChatsCommand, mixed, JournalTunnel>
     */
    public function handle(JournalTunnel $tunnel, TunnelReading $reading): Generator
    {
        $isMoved = $tunnel->isMovedBy($reading);

        $tunnel->follow($reading);

        if ($isMoved) {
            yield new EndSharedChatsCommand();
        }

        return $tunnel;
    }
}
