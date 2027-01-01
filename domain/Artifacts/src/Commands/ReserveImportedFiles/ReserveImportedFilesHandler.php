<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\ReserveImportedFiles;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Settings\Contracts\Settings;
use Domain\Artifacts\Dto\HeldUpload;
use Domain\Artifacts\Models\ArtifactFile;
use Domain\Artifacts\Support\ArtifactDisk;

#[Handles(ReserveImportedFilesCommand::class)]
final readonly class ReserveImportedFilesHandler extends CommandHandler
{
    public function __construct(private Settings $settings, private ArtifactDisk $disk) {}

    /**
     * Takes the room and gives the id of each, in the order of the files.
     *
     * @param  ReserveImportedFilesCommand  $command
     * @param  Actor  $actor
     * @return list<string>
     */
    public function handle(ReserveImportedFilesCommand $command, Actor $actor): array
    {
        // The files themselves are among those held, so their bytes are not counted twice.
        $own = array_sum(array_map(static fn (HeldUpload $file): int => $file->held->size, $command->files));
        $others = max(0, $this->disk->bytesHeldOfZips() - $own);

        $files = ArtifactFile::reserveAll($actor, $command->files, $this->settings, $others);

        return array_map(static fn (ArtifactFile $file): string => $file->id, $files);
    }
}
