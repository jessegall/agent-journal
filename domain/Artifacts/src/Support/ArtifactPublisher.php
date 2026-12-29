<?php

declare(strict_types=1);

namespace Domain\Artifacts\Support;

use App\Authorization\Authorize;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Options\Option;
use Domain\Artifacts\Commands\PublishArtifact\PublishArtifactCommand;
use Domain\Artifacts\Data\PublishArtifactData;
use Domain\Artifacts\Dto\HeldUpload;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactFile;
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
        private ScreenPlanner $planner,
    ) {}

    /**
     * The artifact with its new version; refused before anything is read for an actor that may not change it.
     */
    public function publish(Artifact $artifact, PublishArtifactData $data): ArtifactResource
    {
        $command = $this->commandFor($artifact, $data);

        try {
            return $this->commands->dispatch($command);
        } catch (DomainRefusal $refusal) {
            $this->withdraw($command);

            throw $refusal;
        }
    }

    /**
     * Refuses the actor who acts when it may not change the artifact.
     */
    public function assertMayPublish(Artifact $artifact): void
    {
        $this->gate->forUser($this->current->actor())->authorize(Authorize::Update, $artifact);
    }

    /**
     * Gives back the room of the files of a publish that was refused.
     */
    public function withdraw(PublishArtifactCommand $command): void
    {
        $this->staging->withdraw($command->files);
    }

    /**
     * The command of the publish, with its files kept already; refused like publish before anything is read.
     */
    public function commandFor(Artifact $artifact, PublishArtifactData $data): PublishArtifactCommand
    {
        $actor = $this->current->actor();

        $this->assertMayPublish($artifact);

        $base = $artifact->filesAt($data->basedOn)->all();
        $digests = array_map(static fn (ArtifactFile $file): string => $file->digest, $base);

        return $this->commandOf(
            $artifact,
            $digests,
            $this->staging->hold($artifact, $actor, $base, $data->files),
            $data->basedOn,
            $data->removed,
            $data->change,
        );
    }

    /**
     * The artifact with its first version, of files that are held already.
     *
     * @param  Artifact  $artifact  one without a version
     * @param  list<HeldUpload>  $held
     * @param  string  $change
     * @return ArtifactResource
     */
    public function publishFirst(Artifact $artifact, array $held, string $change): ArtifactResource
    {
        $this->assertMayPublish($artifact);

        $command = $this->commandOf($artifact, [], $held, 0, [], $change);

        try {
            return $this->commands->dispatch($command);
        } catch (DomainRefusal $refusal) {
            $this->withdraw($command);

            throw $refusal;
        }
    }

    /**
     * @param  Artifact  $artifact
     * @param  array<string, string>  $digests  those of the version the publish is based on
     * @param  list<HeldUpload>  $held
     * @param  int  $basedOn
     * @param  list<string>  $removed
     * @param  string  $change
     * @return PublishArtifactCommand
     */
    private function commandOf(
        Artifact $artifact,
        array $digests,
        array $held,
        int $basedOn,
        array $removed,
        string $change,
    ): PublishArtifactCommand {
        try {
            // The index is read before any room is taken.
            $tie = $artifact->systemTie();
            $screens = $this->planner->plan($artifact->asResource(), $digests, $held, $removed, Option::fromValue($tie));
            $files = $this->staging->reserve($artifact, $held);
        } finally {
            $this->staging->discard($held);
        }

        return new PublishArtifactCommand(
            $artifact->id,
            $basedOn,
            $files,
            $removed,
            $change,
            $screens,
        );
    }
}
