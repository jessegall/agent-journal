<?php

declare(strict_types=1);

namespace Domain\Artifacts\Support;

use App\Authorization\Authorize;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use Domain\Artifacts\Commands\PublishArtifact\PublishArtifactCommand;
use Domain\Artifacts\Data\PublishArtifactData;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Resources\ArtifactResource;
use Illuminate\Contracts\Auth\Access\Gate;

/**
 * Publishes a version as the actor who acts: the files are kept first, then the version is made of them.
 */
final readonly class ArtifactPublisher
{
    public function __construct(
        private ArtifactStaging $staging,
        private CommandBus $commands,
        private CurrentActor $current,
        private Gate $gate,
    ) {}

    /**
     * The artifact with its new version; refused before anything is read for an actor that may not change it.
     */
    public function publish(Artifact $artifact, PublishArtifactData $data): ArtifactResource
    {
        $actor = $this->current->actor();

        $this->gate->forUser($actor)->authorize(Authorize::Update, $artifact);

        $files = $this->staging->stage($artifact, $actor, $data->basedOn, $data->files);
        $command = new PublishArtifactCommand($artifact->id, $data->basedOn, $files, $data->removed, $data->change);

        return $this->commands->dispatch($command);
    }
}
