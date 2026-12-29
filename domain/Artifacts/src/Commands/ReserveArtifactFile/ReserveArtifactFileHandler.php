<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\ReserveArtifactFile;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Some;
use App\Engine\Settings\Contracts\Settings;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactFile;
use Domain\Artifacts\Support\ArtifactDisk;

#[Handles(ReserveArtifactFileCommand::class)]
final readonly class ReserveArtifactFileHandler extends CommandHandler
{
    public function __construct(private Settings $settings, private ArtifactDisk $disk) {}

    /**
     * Takes the room.
     */
    public function handle(ReserveArtifactFileCommand $command, Artifact $artifact, Actor $actor): ArtifactFile
    {
        return ArtifactFile::reserve(
            $actor,
            $command->digest,
            $command->size,
            $command->type,
            $this->settings,
            $this->disk->bytesHeldOfZips(),
            new Some($artifact->id),
            $command->uploadId,
        );
    }
}
