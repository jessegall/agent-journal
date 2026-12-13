<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\RecordUnknownVolumes;

use Domain\Projects\Commands\ProjectCommand;
use Domain\Projects\Data\RecordUnknownVolumesData;

/**
 * Records which volumes of the installation need a look.
 */
final readonly class RecordUnknownVolumesCommand extends ProjectCommand
{
    public function __construct(public RecordUnknownVolumesData $data) {}
}
