<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Data;

use Spatie\LaravelData\Data;
use App\Deprecated\Processes\Data\AdmittedProcessRunData;
use App\Deprecated\Processes\Data\ProcessRefusalData;

/**
 * The committed outcome of a shell admission.
 *
 * @deprecated
 */
final class RecordedProcessRunData extends Data
{
    public function __construct(public readonly AdmittedProcessRunData|ProcessRefusalData $outcome) {}
}
