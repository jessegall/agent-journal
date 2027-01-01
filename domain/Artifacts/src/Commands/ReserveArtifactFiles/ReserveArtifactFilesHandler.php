<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\ReserveArtifactFiles;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Some;
use App\Engine\Settings\Contracts\Settings;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactFile;
use Domain\Artifacts\Support\ArtifactDisk;

#[Handles(ReserveArtifactFilesCommand::class)]
final readonly class ReserveArtifactFilesHandler extends CommandHandler
{
    public function __construct(private Settings $settings, private ArtifactDisk $disk) {}

    /**
     * Takes the room and gives the id of each, in the order of the files.
     *
     * @param  ReserveArtifactFilesCommand  $command
     * @param  Artifact  $artifact
     * @param  Actor  $actor
     * @return list<string>
     */
    public function handle(ReserveArtifactFilesCommand $command, Artifact $artifact, Actor $actor): array
    {
        $files = ArtifactFile::reserveAll(
            $actor,
            $command->files,
            $this->settings,
            $this->disk->bytesHeldOfZips(),
            new Some($artifact->id),
        );

        return array_map(static fn (ArtifactFile $file): string => $file->id, $files);
    }
}
