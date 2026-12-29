<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\ClaimStillScreens;

use Domain\Artifacts\Commands\ArtifactCommand;

/**
 * Takes waiting screens of one version of an actor for one writer.
 *
 * @extends ArtifactCommand<void>
 */
final readonly class ClaimStillScreensCommand extends ArtifactCommand
{
    public function __construct(public string $actorId, public string $claimId) {}
}
