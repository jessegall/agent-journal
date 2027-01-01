<?php

declare(strict_types=1);

namespace Domain\Artifacts\Support;

use App\Engine\Background\Contracts\BackgroundWork;
use App\Engine\Background\LeaseRhythm;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Sharing\Dto\LinkAddress;
use App\Engine\Sharing\Enums\LinkDoor;
use App\Engine\Sharing\PublicLinks;
use Carbon\CarbonImmutable;
use Domain\Artifacts\Commands\PauseArtifactLinks\PauseArtifactLinksCommand;
use Domain\Artifacts\Commands\RenewArtifactLinkLease\RenewArtifactLinkLeaseCommand;
use Domain\Artifacts\Models\ArtifactLinkLease;
use Illuminate\Container\Attributes\Config;
use Override;

/**
 * Keeps the lease of the links running while links are on and have an address. Without it every link pauses within a
 * minute.
 */
final class ArtifactLinkLeaseKeeper implements BackgroundWork
{
    private CarbonImmutable $nextAt;

    public function __construct(
        private readonly PublicLinks $links,
        private readonly CommandBus $commands,
        private readonly LeaseRhythm $rhythm,
        private readonly ReleaseRules $rules,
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

        $this->nextAt = CarbonImmutable::now()->addSeconds(LeaseRhythm::RETRY_SECONDS);

        if ($this->rhythm->isHeld()) {
            return;
        }

        // Read before anything else, so that ending a link in between is never overlooked.
        $revision = ArtifactLinkLease::currentRevision();

        foreach ($this->links->address() as $address) {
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
        $this->commands->dispatch(new PauseArtifactLinksCommand());
    }

    /**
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
