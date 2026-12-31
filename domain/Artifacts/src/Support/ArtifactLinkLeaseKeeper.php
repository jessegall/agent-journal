<?php

declare(strict_types=1);

namespace Domain\Artifacts\Support;

use App\Engine\Background\Contracts\BackgroundWork;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Settings\Contracts\Settings;
use App\Engine\Updates\Enums\HoldStatus;
use App\Engine\Updates\RedisProbe;
use App\Engine\Updates\UpdateHold;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Domain\Artifacts\Commands\PauseArtifactLinks\PauseArtifactLinksCommand;
use Domain\Artifacts\Commands\RenewArtifactLinkLease\RenewArtifactLinkLeaseCommand;
use Domain\Artifacts\Contracts\ArtifactLinkAddress;
use Domain\Artifacts\Dto\LinkAddress;
use Domain\Artifacts\Enums\LinkDoor;
use Domain\Artifacts\Models\ArtifactLink;
use Domain\Artifacts\Models\ArtifactLinkLease;
use Illuminate\Container\Attributes\Config;
use Illuminate\Contracts\Foundation\Application;
use Override;

/**
 * Keeps the lease of the links running while links are on and have an address. Without it every link pauses within a
 * minute.
 */
final class ArtifactLinkLeaseKeeper implements BackgroundWork
{
    /**
     * How long, in seconds, a lease runs.
     */
    private const int LEASE_SECONDS = 60;

    private const int RENEW_SECONDS = 20;

    /**
     * How soon it looks again while there is nothing to lease.
     */
    private const int RETRY_SECONDS = 5;

    private CarbonImmutable $nextAt;

    public function __construct(
        private readonly Journal $journal,
        private readonly CommandBus $commands,
        private readonly RedisProbe $redis,
        private readonly UpdateHold $hold,
        private readonly Application $app,
        private readonly ReleaseRules $rules,
        private readonly Settings $settings,
        #[Config('artifacts.viewer_build')]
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

        $this->nextAt = CarbonImmutable::now()->addSeconds(self::RETRY_SECONDS);

        if (! $this->settings->switchOf(ArtifactLink::ON_SETTING) || $this->isHeld()) {
            return;
        }

        // Read before anything else, so that ending a link in between is never overlooked.
        $revision = ArtifactLinkLease::currentRevision();

        foreach ($this->address() as $address) {
            $seconds = $this->secondsFor($address);

            if ($seconds > 0) {
                $this->commands->dispatch(
                    new RenewArtifactLinkLeaseCommand(
                        $address,
                        $this->rules->number(),
                        $seconds,
                        $revision,
                        $this->viewerBuild,
                        ReleaseRules::OLDEST_SAFE_COPY,
                    ),
                );

                $this->nextAt = CarbonImmutable::now()->addSeconds(self::RENEW_SECONDS);
            }
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function stop(): void
    {
        $this->commands->dispatch(new PauseArtifactLinksCommand());
    }

    /**
     * Whether an update holds the journal, or Redis is gone.
     */
    private function isHeld(): bool
    {
        return $this->redis->status()->isNot(HoldStatus::Open)
            || $this->app->maintenanceMode()->active()
            || $this->hold->isHandedOver();
    }

    /**
     * The address links can be opened at now.
     *
     * @return Option<LinkAddress>
     */
    private function address(): Option
    {
        foreach ($this->journal->extensions()->implementing(ArtifactLinkAddress::class)->make() as $source) {
            return $source->standing();
        }

        return new None();
    }

    /**
     * How long the lease of the address runs: never past a minute after its tunnel was last seen.
     */
    private function secondsFor(LinkAddress $address): int
    {
        if ($address->door->is(LinkDoor::Direct)) {
            return self::LEASE_SECONDS;
        }

        $seen = $address->seenAt->map($this->secondsLeftSince(...))->getOrElse(0);

        return min(self::LEASE_SECONDS, $seen);
    }

    /**
     * How many seconds are left of a lease from that sighting.
     */
    private function secondsLeftSince(CarbonInterface $seenAt): int
    {
        return max(0, (int) CarbonImmutable::now()->diffInSeconds($seenAt->addSeconds(self::LEASE_SECONDS)));
    }
}
