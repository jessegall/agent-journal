<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\EndArtifactProgress;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Artifacts\Models\Artifact;

#[Handles(EndArtifactProgressCommand::class)]
final readonly class EndArtifactProgressHandler extends CommandHandler
{
    /**
     * Ends the mark, unless there is none or a later version set the one that stands.
     */
    public function handle(EndArtifactProgressCommand $command, Artifact $artifact): Artifact
    {
        foreach ($command->version as $version) {
            if ($artifact->version !== $version) {
                return $artifact;
            }
        }

        $artifact->endProgress();

        return $artifact;
    }
}
