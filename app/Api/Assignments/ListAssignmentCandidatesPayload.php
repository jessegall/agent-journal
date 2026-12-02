<?php

declare(strict_types=1);

namespace App\Api\Assignments;

use App\Api\Attributes\Endpoint;
use App\Api\Contracts\Domains\ApiPayload;
use App\Processes\Enums\ApiEffect;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * Lists the candidate sets an auto-assignment of one kind of record can take from.
 *
 * @implements ApiPayload<CandidatesList>
 */
#[MapName(SnakeCaseMapper::class)]
#[Endpoint('assignments/auto/pools', 'POST', CandidatesList::class, ApiEffect::Read)]
final class ListAssignmentCandidatesPayload extends Data implements ApiPayload
{
    public function __construct(
        #[Max(100)]
        public readonly string $assignableType,
    ) {}
}
