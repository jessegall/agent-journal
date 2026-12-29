<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\ReserveArtifactFile;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Settings\Contracts\Settings;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactFile;

#[Handles(ReserveArtifactFileCommand::class)]
final readonly class ReserveArtifactFileHandler extends CommandHandler
{
    public function __construct(private Settings $settings) {}

    /**
     * Takes the room.
     */
    public function handle(ReserveArtifactFileCommand $command, Artifact $artifact, Actor $actor): ArtifactFile
    {
        return ArtifactFile::reserve(
            $actor,
            $artifact->id,
            $command->digest,
            $command->size,
            $command->type,
            $this->settings,
            $command->uploadId,
        );
    }
}
