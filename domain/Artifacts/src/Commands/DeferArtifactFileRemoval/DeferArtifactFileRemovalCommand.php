<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\DeferArtifactFileRemoval;

use Domain\Artifacts\Commands\ArtifactCommand;

/**
 * Stores that bytes about to be kept are removed later unless something names them.
 *
 * @extends ArtifactCommand<void>
 */
final readonly class DeferArtifactFileRemovalCommand extends ArtifactCommand
{
    public function __construct(public string $digest) {}
}
