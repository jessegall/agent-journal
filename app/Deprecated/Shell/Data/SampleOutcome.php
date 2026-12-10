<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Data;

use App\Deprecated\Shell\Enums\RequestStatus;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;

/**
 * Where a request stands after its sample run ended: awaiting proof with the run, or back to the owner's approval,
 * and the exit statuses of its contract that still lack a sample.
 *
 * @deprecated
 */
final class SampleOutcome extends Data
{
    /**
     * @param  list<int>  $unsampledStatuses
     */
    public function __construct(
        public readonly RequestStatus $status,
        #[Ulid]
        public readonly string $runId,
        public readonly array $unsampledStatuses,
    ) {}
}
