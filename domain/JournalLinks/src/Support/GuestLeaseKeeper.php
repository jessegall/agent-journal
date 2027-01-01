<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Support;

use App\Engine\Background\Contracts\BackgroundWork;
use App\Engine\Background\LeaseRhythm;
use App\Engine\Bus\Contracts\CommandBus;
use Carbon\CarbonImmutable;
use Domain\JournalLinks\Commands\RenewGuestLease\RenewGuestLeaseCommand;
use Domain\JournalLinks\Dto\StandingAddress;
use Domain\JournalLinks\Models\GuestLink;
use Illuminate\Container\Attributes\Config;
use Override;

/**
 * Keeps the lease of the guest program running while a guest link stands. Without it every visit pauses within a
 * minute.
 */
final class GuestLeaseKeeper implements BackgroundWork
{
    private CarbonImmutable $nextAt;

    public function __construct(
        private readonly CommandBus $commands,
        private readonly LeaseRhythm $rhythm,
        private readonly StandingAddressReader $addresses,
        #[Config('journal.guests.build')]
        private readonly string $build,
    ) {
        $this->nextAt = CarbonImmutable::now();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function run(): void
    {
        if ($this->nextAt->isFuture()) {
            return;
        }

        $this->nextAt = CarbonImmutable::now()->addSeconds(LeaseRhythm::RETRY_SECONDS);

        if (! GuestLink::query()->notEnded()->exists() || $this->rhythm->isHeld()) {
            return;
        }

        foreach ($this->addresses->read() as $address) {
            $seconds = $this->secondsFor($address);

            if ($seconds > 0) {
                $this->commands->dispatch(new RenewGuestLeaseCommand($address, $this->build, $seconds));

                $this->nextAt = CarbonImmutable::now()->addSeconds(LeaseRhythm::RENEW_SECONDS);
            }
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function stop(): void {}

    /**
     * How long the lease of the address runs.
     */
    private function secondsFor(StandingAddress $address): int
    {
        if (! $address->isTunnel) {
            return $this->rhythm->fullSeconds();
        }

        return $this->rhythm->secondsSince($address->seenAt);
    }
}
