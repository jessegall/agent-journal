<?php

declare(strict_types=1);

namespace Domain\Artifacts\Support;

use App\Authorization\Authorize;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Artifacts\Commands\PublishArtifact\PublishArtifactCommand;
use Domain\Artifacts\Data\PublishArtifactData;
use Domain\Artifacts\Dto\HeldUpload;
use Domain\Artifacts\Dto\SystemInForce;
use Domain\Artifacts\Dto\SystemSwitch;
use Domain\Artifacts\Enums\ArtifactType;
use Domain\Artifacts\Exceptions\ArtifactRefused;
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
        private DesignSystemsInForce $systems,
    ) {}

    /**
     * The artifact with its new version; refused before anything is read for an actor that may not change it.
     *
     * @param  Artifact  $artifact
     * @param  PublishArtifactData  $data
     * @param  Option<SystemSwitch>  $system
     * @return ArtifactResource
     */
    public function publish(
        Artifact $artifact,
        PublishArtifactData $data,
        Option $system = new None(),
    ): ArtifactResource {
        $command = $this->commandFor($artifact, $data, $system);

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
     *
     * @param  Artifact  $artifact
     * @param  PublishArtifactData  $data
     * @param  Option<SystemSwitch>  $system
     * @return PublishArtifactCommand
     */
    public function commandFor(
        Artifact $artifact,
        PublishArtifactData $data,
        Option $system = new None(),
    ): PublishArtifactCommand {
        $actor = $this->current->actor();

        $this->assertMayPublish($artifact);

        $tie = $this->tieAfter($artifact, $system);
        $base = $artifact->filesAt($data->basedOn)->all();
        $digests = array_map(static fn (ArtifactFile $file): string => $file->digest, $base);

        return $this->commandOf(
            $artifact,
            $digests,
            $this->staging->hold($artifact, $actor, $base, $data->files),
            $data,
            $tie,
            $system,
        );
    }

    /**
     * @param  Artifact  $artifact
     * @param  array<string, string>  $digests  those of the version the publish is based on
     * @param  list<HeldUpload>  $held
     * @param  PublishArtifactData  $data
     * @param  Option<string>  $tie  the design system version the screens are drawn with
     * @param  Option<SystemSwitch>  $system
     * @return PublishArtifactCommand
     */
    private function commandOf(
        Artifact $artifact,
        array $digests,
        array $held,
        PublishArtifactData $data,
        Option $tie = new None(),
        Option $system = new None(),
    ): PublishArtifactCommand {
        try {
            // The index is read before any room is taken.
            $screens = $this->planner->plan($artifact->asResource(), $digests, $held, $data->removed, $tie);
            $files = $this->staging->reserve($artifact, $held);
        } finally {
            $this->staging->discard($held);
        }

        return new PublishArtifactCommand(
            $artifact->id,
            $data->basedOn,
            $files,
            $data->removed,
            $data->change,
            $screens,
            $system,
        );
    }

    /**
     * The design system a next version is drawn with, the named one or none; refused for a design system, which is
     * drawn with none, and for one nobody chose.
     *
     * @param  Artifact  $artifact
     * @param  Option<string>  $systemId
     * @return SystemSwitch
     */
    public function switchFor(Artifact $artifact, Option $systemId = new None()): SystemSwitch
    {
        if ($artifact->type->is(ArtifactType::System)) {
            throw ArtifactRefused::systemTakesNone();
        }

        $project = Option::fromValue($artifact->project_key->getOrElse(null));

        return new SystemSwitch($systemId->map(
            fn (string $named): SystemInForce => $this->systems->requireNamedFor($named, $project),
        ));
    }

    /**
     * The design system version the next version is drawn with, as one text; none for without one.
     *
     * @param  Artifact  $artifact
     * @param  Option<SystemSwitch>  $system
     * @return Option<string>
     */
    private function tieAfter(Artifact $artifact, Option $system = new None()): Option
    {
        foreach ($system as $switch) {
            return $switch->system->map(
                static fn (SystemInForce $found): string => "{$found->system->id}@{$found->version}",
            );
        }

        return $artifact->systemTie();
    }
}
