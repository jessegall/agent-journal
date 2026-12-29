<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\UseDesignSystemVersion;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactSystemChoice;
use Domain\Artifacts\Support\DesignSystemService;

#[Handles(UseDesignSystemVersionCommand::class)]
final readonly class UseDesignSystemVersionHandler extends CommandHandler
{
    public function __construct(private DesignSystemService $choosing) {}

    /**
     * Moves each choice the person may change on to the newest version, leaving those that have it.
     */
    public function handle(UseDesignSystemVersionCommand $command, Artifact $artifact, Actor $actor): void
    {
        $choices = $this->choosing->requireMovableTo($actor, $artifact, $command->data->version);

        ArtifactSystemChoice::useVersion(array_values(array_filter(
            $choices,
            static fn (ArtifactSystemChoice $choice): bool => $choice->version !== $artifact->version,
        )), $artifact);
    }
}
