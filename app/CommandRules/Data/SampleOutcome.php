<?php

declare(strict_types=1);

namespace App\CommandRules\Data;

use App\CommandRules\Enums\RequestStatus;
use Spatie\LaravelData\Dto;

/**
 * Where a request stands after its sample run ended: awaiting proof with the run, or back to the owner's approval,
 * and the exit statuses of its contract that still lack a sample.
 */
final class SampleOutcome extends Dto
{
    /**
     * @param  list<int>  $unsampledStatuses
     */
    public function __construct(
        public readonly RequestStatus $status,
        public readonly string $runId,
        public readonly array $unsampledStatuses,
    ) {}
}
