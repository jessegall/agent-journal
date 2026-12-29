<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\EndArtifactLinks;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Artifacts\Jobs\RemoveReleaseFolder;
use Domain\Artifacts\Models\ArtifactLink;
use Domain\Artifacts\Models\ArtifactLinkLease;
use Domain\Artifacts\Support\LinkEnder;
use Generator;

#[Handles(EndArtifactLinksCommand::class)]
final readonly class EndArtifactLinksHandler extends CommandHandler
{
    public function __construct(private LinkEnder $ender) {}

    /**
     * Ends them. For a door the lease is written first, so no link is issued on its address meanwhile.
     *
     * @param  EndArtifactLinksCommand  $command
     * @return Generator<int, RemoveReleaseFolder>
     */
    public function handle(EndArtifactLinksCommand $command): Generator
    {
        foreach ($command->door as $door) {
            ArtifactLinkLease::pause($command->door);

            yield from $this->ender->end(ArtifactLink::query()->throughDoor($door), $command->reason);
        }

        foreach ($command->issuerActorId as $actorId) {
            yield from $this->ender->end(ArtifactLink::query()->issuedBy($actorId), $command->reason);

            yield from $this->ender->discardReviewsOf($actorId);
        }

        foreach ($command->artifactId as $artifactId) {
            yield from $this->ender->end(ArtifactLink::query()->whereKey($artifactId), $command->reason);
        }
    }
}
