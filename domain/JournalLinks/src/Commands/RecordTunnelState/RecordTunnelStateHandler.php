<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Commands\RecordTunnelState;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\JournalLinks\Dto\TunnelReading;
use Domain\JournalLinks\Jobs\EraseLinkKey;
use Domain\JournalLinks\Models\JournalTunnel;
use Domain\JournalLinks\Support\SharedChatCloser;
use Domain\JournalLinks\Support\TunnelAddressDependents;
use Generator;

#[Handles(RecordTunnelStateCommand::class)]
final readonly class RecordTunnelStateHandler extends CommandHandler
{
    public function __construct(private SharedChatCloser $chats, private TunnelAddressDependents $dependents) {}

    /**
     * Has the tunnel follow what its program printed.
     *
     * @param  JournalTunnel  $tunnel
     * @param  TunnelReading  $reading
     * @return Generator<mixed, EraseLinkKey, mixed, JournalTunnel>
     */
    public function handle(JournalTunnel $tunnel, TunnelReading $reading): Generator
    {
        $isMoved = $tunnel->isMovedBy($reading);

        $tunnel->follow($reading);

        if ($isMoved) {
            yield from $this->chats->closeAll();
        }

        if ($tunnel->isAddressTaken()) {
            $this->dependents->end();
        } elseif (! $tunnel->isOpen()) {
            $this->dependents->pause();
        }

        return $tunnel;
    }
}
