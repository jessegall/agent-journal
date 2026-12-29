<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\RemoveArtifactFiles;

use Domain\Artifacts\Commands\ArtifactCommand;

/**
 * Gives back the room of files that belong to no version.
 *
 * @extends ArtifactCommand<void>
 */
final readonly class RemoveArtifactFilesCommand extends ArtifactCommand
{
    /**
     * @param  list<string>  $fileIds
     */
    public function __construct(public array $fileIds) {}
}
