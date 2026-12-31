<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\ClaimPlayingFile;

use Domain\Artifacts\Commands\ArtifactCommand;

/**
 * Takes the waiting playing file of a version for one writer; true when it was waiting.
 *
 * @extends ArtifactCommand<bool>
 */
final readonly class ClaimPlayingFileCommand extends ArtifactCommand
{
    public function __construct(public string $versionId, public string $claimId) {}
}
