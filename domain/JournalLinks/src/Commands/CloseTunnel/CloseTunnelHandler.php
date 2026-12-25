<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Commands\CloseTunnel;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\JournalLinks\Models\JournalTunnel;

#[Handles(CloseTunnelCommand::class)]
final readonly class CloseTunnelHandler extends CommandHandler
{
    /**
     * Closes the tunnel that is to be open; nothing when none is.
     */
    public function handle(): void
    {
        foreach (JournalTunnel::query()->turnedOn()->get() as $chosen) {
            $chosen->turnOff();
        }
    }
}
