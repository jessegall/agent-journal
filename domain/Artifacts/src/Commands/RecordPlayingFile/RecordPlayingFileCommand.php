<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\RecordPlayingFile;

use Domain\Artifacts\Commands\ArtifactCommand;
use Domain\Artifacts\Dto\ScreenOutcome;

/**
 * Keeps what came back of the playing file one writer claimed.
 *
 * @extends ArtifactCommand<void>
 */
final readonly class RecordPlayingFileCommand extends ArtifactCommand
{
    /**
     * @param  string  $versionId
     * @param  string  $claimId
     * @param  ScreenOutcome  $outcome
     * @param  string  $rules  the number of the writer the file was written with
     */
    public function __construct(
        public string $versionId,
        public string $claimId,
        public ScreenOutcome $outcome,
        public string $rules,
    ) {}
}
