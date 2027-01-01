<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\CreateArtifact;

use App\Engine\Actors\ActorUserReader;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Artifacts\Data\ArtifactTieData;
use Domain\Artifacts\Data\CreateArtifactData;
use Domain\Artifacts\Dto\InProgressMark;
use Domain\Artifacts\Dto\SystemInForce;
use Domain\Artifacts\Enums\ArtifactType;
use Domain\Artifacts\Jobs\EndArtifactProgressLater;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Support\DesignSystemsInForce;
use Generator;

#[Handles(CreateArtifactCommand::class)]
final readonly class CreateArtifactHandler extends CommandHandler
{
    public function __construct(
        private ActorUserReader $users,
        private DesignSystemsInForce $systems,
    ) {}

    /**
     * Makes the artifact for the actor and the user the actor works for.
     *
     * @param  CreateArtifactCommand  $command
     * @param  Actor  $actor
     * @param  CreateArtifactData  $data
     * @return Generator<int, EndArtifactProgressLater, mixed, Artifact>
     */
    public function handle(CreateArtifactCommand $command, Actor $actor, CreateArtifactData $data): Generator
    {
        $userId = $this->users->userIdOf($actor->actorId());
        $artifact = Artifact::create($actor, $userId, $data);

        foreach ($this->systemFor($data, $command->system) as $found) {
            $tie = ArtifactTieData::from(['version' => $found->version]);

            $artifact->tieTo($found->system, $tie);
        }

        if ($command->inProgress !== []) {
            $mark = InProgressMark::from($actor->actorId(), $command->inProgress);

            $artifact->markInProgress($mark);

            yield new EndArtifactProgressLater($artifact->id, $artifact->version, $mark->until);
        }

        return $artifact;
    }

    /**
     * The design system the new artifact is made with: the one named, else for a design the one that counts for its
     * project. Refused for one that is named and nobody chose.
     *
     * @param  CreateArtifactData  $data
     * @param  Option<string>  $asked
     * @return Option<SystemInForce>
     */
    private function systemFor(CreateArtifactData $data, Option $asked = new None()): Option
    {
        if ($data->type->is(ArtifactType::System)) {
            return new None();
        }

        foreach ($asked as $named) {
            return new Some($this->systems->requireNamedFor($named, $data->projectKey));
        }

        if ($data->type->is(ArtifactType::Report)) {
            return new None();
        }

        return $this->systems->forProject($data->projectKey);
    }
}
