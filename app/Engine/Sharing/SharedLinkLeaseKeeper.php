<?php

declare(strict_types=1);

namespace App\Engine\Sharing;

use App\Engine\Background\Contracts\BackgroundWork;
use App\Engine\Background\LeaseRhythm;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Sharing\Commands\PauseSharedLinkLease\PauseSharedLinkLeaseCommand;
use App\Engine\Sharing\Commands\RenewSharedLinkLease\RenewSharedLinkLeaseCommand;
use App\Engine\Sharing\Dto\LinkAddress;
use App\Engine\Sharing\Enums\LinkDoor;
use App\Engine\Sharing\Models\SharedLinkLease;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\Config;
use Override;

/**
 * Keeps the lease of the shared pages running while public links are on and have an address. Without it every one of them
 * closes within a minute.
 */
final class SharedLinkLeaseKeeper implements BackgroundWork
{
    private CarbonImmutable $nextAt;

    public function __construct(
        private readonly PublicLinks $links,
        private readonly CommandBus $commands,
        private readonly LeaseRhythm $rhythm,
        #[Config('journal.viewer_build')]
        private readonly string $viewerBuild,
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

        if ($this->rhythm->isHeld()) {
            return;
        }

        if (! $this->links->areOn()) {
            $this->closeOpenPages();

            return;
        }

        // Read before the address, so that a pause in between is never overlooked.
        $revision = SharedLinkLease::currentRevision();

        foreach ($this->links->address() as $address) {
            $seconds = $this->secondsFor($address);

            if ($seconds > 0) {
                $this->commands->dispatch(
                    new RenewSharedLinkLeaseCommand($address, $seconds, $revision, $this->viewerBuild),
                );

                $this->nextAt = CarbonImmutable::now()->addSeconds(LeaseRhythm::RENEW_SECONDS);
            }
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function stop(): void
    {
        $this->commands->dispatch(new PauseSharedLinkLeaseCommand());
    }

    /**
     * Closes the pages a running lease still has open, once public links are off.
     */
    private function closeOpenPages(): void
    {
        if (SharedLinkLease::query()->running()->exists()) {
            $this->stop();
        }
    }

    /**
     * How long the lease of the address runs.
     */
    private function secondsFor(LinkAddress $address): int
    {
        if ($address->door->is(LinkDoor::Direct)) {
            return $this->rhythm->fullSeconds();
        }

        return $this->rhythm->secondsSince($address->seenAt);
    }
}
