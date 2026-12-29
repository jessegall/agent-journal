<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\RecordStillScreens;

use Domain\Artifacts\Commands\ArtifactCommand;
use Domain\Artifacts\Dto\ScreenOutcome;

/**
 * Keeps what came back of the screens one writer claimed.
 *
 * @extends ArtifactCommand<void>
 */
final readonly class RecordStillScreensCommand extends ArtifactCommand
{
    /**
     * @param  string  $actorId
     * @param  string  $claimId
     * @param  string  $versionId
     * @param  list<ScreenOutcome>  $outcomes
     * @param  string  $rules  the number of the writer the screens were written with
     */
    public function __construct(
        public string $actorId,
        public string $claimId,
        public string $versionId,
        public array $outcomes,
        public string $rules,
    ) {}
}
