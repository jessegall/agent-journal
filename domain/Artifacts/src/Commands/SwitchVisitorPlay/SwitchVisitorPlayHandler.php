<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\SwitchVisitorPlay;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Option;
use Domain\Artifacts\Exceptions\LinkRefused;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactLink;
use Domain\Artifacts\Models\ArtifactRelease;
use Domain\Artifacts\Support\LinkSharer;

#[Handles(SwitchVisitorPlayCommand::class)]
final readonly class SwitchVisitorPlayHandler extends CommandHandler
{
    public function __construct(private LinkSharer $sharer) {}

    /**
     * Switches Play of the link the dialog showed; on only for a copy the person saw play.
     */
    public function handle(SwitchVisitorPlayCommand $command, Actor $actor, Artifact $artifact): void
    {
        $person = $this->sharer->personOf($actor)->getOrThrow(LinkRefused::personOnly());

        foreach (ArtifactLink::findById($artifact->id) as $link) {
            if ($command->plays) {
                $shownLink = $link->generation === $command->generation ? $link : null;

                Option::fromValue($shownLink)
                    ->flatMap(static fn (ArtifactLink $shown): Option => $shown->release_id)
                    ->flatMap(ArtifactRelease::findById(...))
                    ->filter(static fn (ArtifactRelease $release): bool => $release->isPreviewedBy($person)
                        && $release->play()->isDefined())
                    ->getOrThrow(LinkRefused::changed());
            }

            if ($command->plays) {
                $link->startPlaying($artifact);
            } else {
                $link->stopPlaying($artifact);
            }
        }
    }
}
