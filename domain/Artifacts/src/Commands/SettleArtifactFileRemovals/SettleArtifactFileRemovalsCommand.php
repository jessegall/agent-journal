<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\SettleArtifactFileRemovals;

use Domain\Artifacts\Commands\ArtifactCommand;

/**
 * Ends what is owed for files that were removed or are named again.
 *
 * @extends ArtifactCommand<void>
 */
final readonly class SettleArtifactFileRemovalsCommand extends ArtifactCommand
{
    /**
     * @param  list<string>  $digests
     */
    public function __construct(public array $digests) {}
}
