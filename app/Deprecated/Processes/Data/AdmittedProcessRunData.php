<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Data;

use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;

/**
 * The run registered by a successful shell admission.
 *
 * @deprecated
 */
final class AdmittedProcessRunData extends Data
{
    public function __construct(
        #[Ulid]
        public readonly string $runId,
    ) {}
}
