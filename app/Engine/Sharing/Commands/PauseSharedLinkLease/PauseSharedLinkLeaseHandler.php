<?php

declare(strict_types=1);

namespace App\Engine\Sharing\Commands\PauseSharedLinkLease;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Sharing\Models\SharedLinkLease;

#[Handles(PauseSharedLinkLeaseCommand::class)]
final readonly class PauseSharedLinkLeaseHandler extends CommandHandler
{
    /**
     * Runs the lease out.
     */
    public function handle(PauseSharedLinkLeaseCommand $command): void
    {
        SharedLinkLease::pause($command->door);
    }
}
