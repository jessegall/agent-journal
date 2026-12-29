<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use Domain\Artifacts\Commands\CreateArtifact\CreateArtifactCommand;
use Domain\Artifacts\Data\CreateArtifactData;
use Domain\Artifacts\Enums\ArtifactType;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Resources\ArtifactResource;

/**
 * Seeds artifacts of users and agents, and asks who reads one.
 */
trait SeedsArtifacts
{
    /**
     * A new artifact of the actor.
     */
    private function artifactOf(
        Actor $actor,
        string $title = 'Checkout screens',
        ArtifactType $type = ArtifactType::Design,
    ): ArtifactResource {
        $command = new CreateArtifactCommand(CreateArtifactData::new(type: $type, title: $title));

        return $this->asActor($actor, fn (): ArtifactResource => $this->dispatch($command));
    }

    /**
     * The ids of the artifacts the viewer may read.
     *
     * @param  Actor  $viewer
     * @return list<string>
     */
    private function idsVisibleTo(Actor $viewer): array
    {
        return Artifact::query()->visibleTo($viewer)->orderBy('id')->pluck('id')->all();
    }
}
