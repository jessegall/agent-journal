<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\RecordVolumeSizes;

use Domain\Projects\Commands\ProjectCommand;
use Domain\Projects\Data\RecordVolumeSizesData;

/**
 * Writes down how much the unused volumes of earlier installs hold.
 *
 * @extends ProjectCommand<null>
 */
final readonly class RecordVolumeSizesCommand extends ProjectCommand
{
    public function __construct(public RecordVolumeSizesData $data) {}
}
