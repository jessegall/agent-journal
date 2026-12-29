<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\CreateArtifact;

use App\Engine\Actors\ActorUserReader;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Artifacts\Data\CreateArtifactData;
use Domain\Artifacts\Jobs\DockNewArtifact;
use Domain\Artifacts\Models\Artifact;
use Generator;

#[Handles(CreateArtifactCommand::class)]
final readonly class CreateArtifactHandler extends CommandHandler
{
    public function __construct(private ActorUserReader $users) {}

    /**
     * Makes the artifact for the actor and the user the actor works for, and docks its card.
     *
     * @param  Actor  $actor
     * @param  CreateArtifactData  $data
     * @return Generator<int, DockNewArtifact, mixed, Artifact>
     */
    public function handle(Actor $actor, CreateArtifactData $data): Generator
    {
        $userId = $this->users->userIdOf($actor->actorId());
        $artifact = Artifact::create($actor, $userId, $data);

        yield new DockNewArtifact($artifact->id);

        return $artifact;
    }
}
