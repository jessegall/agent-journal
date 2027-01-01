<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\RemakeStillScreens;

use Domain\Artifacts\Commands\ArtifactCommand;

/**
 * Has screens made anew that another writer made, or that were never made; true when one of them now waits to be drawn.
 *
 * @extends ArtifactCommand<bool>
 */
final readonly class RemakeStillScreensCommand extends ArtifactCommand
{
    /**
     * @param  list<string>  $screenIds
     */
    public function __construct(public array $screenIds) {}
}
