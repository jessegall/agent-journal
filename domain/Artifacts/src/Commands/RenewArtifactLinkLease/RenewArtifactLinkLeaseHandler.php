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
     * Renews the lease unless the address changed since it was read. Ends the links of an address it replaces, and every
     * link and review made by another writer.
     *
     * @param  RenewArtifactLinkLeaseCommand  $command
     * @return Generator<int, RemoveReleaseFolder>
     */
    public function handle(RenewArtifactLinkLeaseCommand $command): Generator
    {
        $before = ArtifactLinkLease::lastOrigin();
        $rulesBefore = ArtifactLinkLease::lastRules();

        $renewed = ArtifactLinkLease::renew(
            $command->address,
            $command->rules,
            $command->viewerBuild,
            $command->seconds,
            $command->revision,
        );

        if (! $renewed) {
            return;
        }

        if ($rulesBefore->filter(static fn (string $rules): bool => $rules !== $command->rules)->isDefined()) {
            yield from $this->ender->end(ArtifactLink::query(), LinkEndReason::Updated);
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
