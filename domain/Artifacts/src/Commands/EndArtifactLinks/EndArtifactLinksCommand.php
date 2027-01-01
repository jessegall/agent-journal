<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\EndArtifactLinks;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sharing\Enums\LinkDoor;
use Domain\Artifacts\Commands\ArtifactCommand;
use Domain\Artifacts\Enums\LinkEndReason;

/**
 * Ends every link the facts name: those through a door, those of a person, or that of one artifact.
 *
 * @extends ArtifactCommand<null>
 */
#[InternalCommand]
final readonly class EndArtifactLinksCommand extends ArtifactCommand
{
    /**
     * @param  LinkEndReason  $reason
     * @param  Option<LinkDoor>  $door  those shown through it
     * @param  Option<string>  $issuerActorId  those this actor issued, and the reviews it has open
     * @param  Option<string>  $artifactId  that of this artifact
     */
    public function __construct(
        public LinkEndReason $reason,
        public Option $door = new None(),
        public Option $issuerActorId = new None(),
        public Option $artifactId = new None(),
    ) {}
}
