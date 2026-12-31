<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\EndArtifactLink;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Option;
use Domain\Artifacts\Data\ArtifactLinkEndData;
use Domain\Artifacts\Enums\LinkEndReason;
use Domain\Artifacts\Exceptions\LinkRefused;
use Domain\Artifacts\Jobs\EraseLinkSecret;
use Domain\Artifacts\Jobs\RemoveReleaseFolder;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactLink;
use Domain\Artifacts\Models\ArtifactRelease;
use Domain\Artifacts\Support\LinkSharer;
use Generator;

#[Handles(EndArtifactLinkCommand::class)]
final readonly class EndArtifactLinkHandler extends CommandHandler
{
    public function __construct(private LinkSharer $sharer) {}

    /**
     * Ends the link in one write, and leaves a newer one alone. Asked again it succeeds.
     *
     * @param  EndArtifactLinkCommand  $command
     * @param  Actor  $actor
     * @param  Artifact  $artifact
     * @return Generator<mixed, RemoveReleaseFolder|EraseLinkSecret, mixed, ArtifactLinkEndData>
     */
    public function handle(EndArtifactLinkCommand $command, Actor $actor, Artifact $artifact): Generator
    {
        $this->sharer->personOf($actor)->getOrThrow(LinkRefused::personOnly());

        $shown = ArtifactLink::findById($artifact->id);
        $ended = ArtifactLink::end($artifact->id, $command->generation, LinkEndReason::Ended);

        foreach ($shown->flatMap(static fn (ArtifactLink $link): Option => $link->release_id) as $releaseId) {
            if (! $ended) {
                continue;
            }

            foreach (ArtifactRelease::findById($releaseId) as $release) {
                $release->end($artifact);
            }

            yield new RemoveReleaseFolder($releaseId);
        }

        foreach ($shown->flatMap(static fn (ArtifactLink $link): Option => $link->secret_reference) as $reference) {
            if ($ended) {
                yield new EraseLinkSecret($artifact->id, $reference);
            }
        }

        $now = ArtifactLink::findById($artifact->id);

        return ArtifactLinkEndData::from([
            'isEnded' => $now->filter(static fn (ArtifactLink $link): bool => $link->secret_digest->isDefined())->isEmpty(),
            'generation' => $now->map(static fn (ArtifactLink $link): int => $link->generation)->getOrElse(0),
        ]);
    }
}
