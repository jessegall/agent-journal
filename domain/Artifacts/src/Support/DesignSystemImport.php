<?php

declare(strict_types=1);

namespace Domain\Artifacts\Support;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Exceptions\DomainRefusal;
use Domain\Artifacts\Commands\CreateArtifact\CreateArtifactCommand;
use Domain\Artifacts\Commands\DeleteArtifact\DeleteArtifactCommand;
use Domain\Artifacts\Data\CreateArtifactData;
use Domain\Artifacts\Enums\ArtifactType;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Resources\ArtifactResource;
use Domain\Artifacts\System\SystemIntake;

/**
 * Makes a design system of what a zip gave, as the person who brought it in.
 */
final readonly class DesignSystemImport
{
    public function __construct(private CommandBus $commands, private ArtifactPublisher $publisher) {}

    /**
     * The new design system with its first version; nothing stays of it when a file is refused after all.
     */
    public function import(SystemIntake $intake, string $title): ArtifactResource
    {
        $data = CreateArtifactData::new(type: ArtifactType::System, title: $title);
        $created = $this->commands->dispatch(new CreateArtifactCommand($data));
        $artifact = Artifact::query()->findOrFail($created->id);

        try {
            return $this->publisher->publishFirst($artifact, $intake->files, __('artifacts.version.brought_in'));
        } catch (DomainRefusal $refusal) {
            $this->commands->dispatch(new DeleteArtifactCommand($created->id));

            throw $refusal;
        }
    }
}
