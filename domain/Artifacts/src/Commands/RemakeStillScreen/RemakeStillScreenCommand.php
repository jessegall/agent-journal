<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\RemakeStillScreen;

use Domain\Artifacts\Commands\ArtifactCommand;

/**
 * Has a screen made anew that another writer made, or that was never made.
 *
 * @extends ArtifactCommand<void>
 */
final readonly class RemakeStillScreenCommand extends ArtifactCommand
{
    public function __construct(public string $screenId) {}
}
