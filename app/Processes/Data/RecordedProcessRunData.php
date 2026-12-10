<?php

declare(strict_types=1);

namespace App\Processes\Data;

use Spatie\LaravelData\Data;

/**
 * The committed outcome of a shell admission.
 *
 * @deprecated
 */
final class RecordedProcessRunData extends Data
{
    public function __construct(public readonly AdmittedProcessRunData|ProcessRefusalData $outcome) {}
}
