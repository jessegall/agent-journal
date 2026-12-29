<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\CreateArtifact;

use App\Engine\Actors\ActorUserReader;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Artifacts\Data\CreateArtifactData;
use Domain\Artifacts\Models\Artifact;

#[Handles(CreateArtifactCommand::class)]
final readonly class CreateArtifactHandler extends CommandHandler
{
    public function __construct(private ActorUserReader $users) {}

    /**
     * Makes the artifact for the actor and the user the actor works for.
     */
    public function handle(Actor $actor, CreateArtifactData $data): Artifact
    {
        $userId = $this->users->userIdOf($actor->actorId());

        return Artifact::create($actor, $userId, $data);
    }
}
