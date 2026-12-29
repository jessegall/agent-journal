<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\DeleteArtifact;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Artifacts\Models\Artifact;

#[Handles(DeleteArtifactCommand::class)]
final readonly class DeleteArtifactHandler extends CommandHandler
{
    /**
     * Deletes the artifact.
     */
    public function handle(DeleteArtifactCommand $command, Artifact $artifact): void
    {
        $artifact->delete();
    }
}
