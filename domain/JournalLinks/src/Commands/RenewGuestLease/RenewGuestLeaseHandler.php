<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Commands\RenewGuestLease;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\JournalLinks\Models\GuestLease;

#[Handles(RenewGuestLeaseCommand::class)]
final readonly class RenewGuestLeaseHandler extends CommandHandler
{
    /**
     * Writes the lease.
     */
    public function handle(RenewGuestLeaseCommand $command): GuestLease
    {
        return GuestLease::create($command->address, $command->build, $command->seconds);
    }
}
