<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\RecordUnusedVolumes;

use Domain\Projects\Commands\ProjectCommand;
use Domain\Projects\Data\RecordUnusedVolumesData;

/**
 * Records which volumes of the installation need a look.
 *
 * @extends ProjectCommand<null>
 */
final readonly class RecordUnusedVolumesCommand extends ProjectCommand
{
    public function __construct(public RecordUnusedVolumesData $data) {}
}
