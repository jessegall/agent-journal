<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\GiveBackStillScreens;

use Domain\Artifacts\Commands\ArtifactCommand;

/**
 * Lets screens wait again whose writer was lost.
 *
 * @extends ArtifactCommand<void>
 */
final readonly class GiveBackStillScreensCommand extends ArtifactCommand
{
    /**
     * @param  list<string>  $screenIds
     */
    public function __construct(public array $screenIds) {}
}
