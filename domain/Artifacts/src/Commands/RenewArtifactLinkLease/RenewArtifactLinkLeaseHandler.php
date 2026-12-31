<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\RenewArtifactLinkLease;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Artifacts\Enums\LinkEndReason;
use Domain\Artifacts\Jobs\RemoveReleaseFolder;
use Domain\Artifacts\Models\ArtifactLink;
use Domain\Artifacts\Models\ArtifactLinkLease;
use Domain\Artifacts\Support\LinkEnder;
use Generator;

#[Handles(RenewArtifactLinkLeaseCommand::class)]
final readonly class RenewArtifactLinkLeaseHandler extends CommandHandler
{
    public function __construct(private LinkEnder $ender) {}

    /**
     * Renews the lease unless the address changed since it was read. Ends the links of an address it replaces and of
     * copies that are no longer safe, and lets go of the reviews another writer made.
     *
     * @param  RenewArtifactLinkLeaseCommand  $command
     * @return Generator<int, RemoveReleaseFolder>
     */
    public function handle(RenewArtifactLinkLeaseCommand $command): Generator
    {
        $before = ArtifactLinkLease::lastOrigin();
        $rulesBefore = ArtifactLinkLease::lastRules();
        $oldestBefore = ArtifactLinkLease::lastOldestSafeCopy();

        $renewed = ArtifactLinkLease::renew(
            $command->address,
            $command->rules,
            $command->viewerBuild,
            $command->seconds,
            $command->revision,
            $command->oldestSafe,
        );

        if (! $renewed) {
            return;
        }

        $isRaised = $oldestBefore->filter(static fn (int $oldest): bool => $oldest < $command->oldestSafe)->isDefined();
        $isRewritten = $rulesBefore->filter(static fn (string $rules): bool => $rules !== $command->rules)->isDefined();

        if ($isRaised) {
            $unsafe = ArtifactLink::query()->showingUnsafe($command->oldestSafe);

            yield from $this->ender->end($unsafe, LinkEndReason::Updated);
        }

        // A review another writer made cannot be approved, and would stand in the way of a new one.
        if ($isRaised || $isRewritten) {
            yield from $this->ender->discardReviews();
        }

        $isReplaced = $before->filter(static fn (string $origin): bool => $origin !== $command->address->origin);

        if ($isReplaced->isEmpty()) {
            return;
        }

        $links = ArtifactLink::query()->awayFrom($command->address->origin);

        yield from $this->ender->end($links, LinkEndReason::AddressLeft);
    }
}
