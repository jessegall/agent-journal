<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\RenameArtifact;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Artifacts\Data\RenameArtifactData;
use Domain\Artifacts\Models\Artifact;

#[Handles(RenameArtifactCommand::class)]
final readonly class RenameArtifactHandler extends CommandHandler
{
    /**
     * Renames the artifact.
     */
    public function handle(RenameArtifactCommand $command, Artifact $artifact, RenameArtifactData $data): Artifact
    {
        $artifact->rename($data);

        return $artifact;
    }
}
