<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Commands\RenewGuestLease;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Command;
use Domain\JournalLinks\Dto\StandingAddress;
use Domain\JournalLinks\Resources\GuestLeaseResource;

/**
 * Leases the public address to the guest program for so many seconds.
 *
 * @extends Command<GuestLeaseResource>
 */
#[InternalCommand]
final readonly class RenewGuestLeaseCommand extends Command
{
    public function __construct(
        public StandingAddress $address,
        public string $build,
        public int $seconds,
    ) {}
}
