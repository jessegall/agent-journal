<?php

declare(strict_types=1);

namespace App\Api\Assignments;

use App\Api\Assignments\Concerns\NamesAutoAssignment;
use App\Api\Attributes\Endpoint;
use App\Api\Contracts\Domains\ApiPayload;
use App\Assignments\Data\AutoAssignmentStatusData;
use App\Processes\Enums\ApiEffect;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * Reads an actor's auto-assignment of one kind of record.
 *
 * @implements ApiPayload<AutoAssignmentStatusData>
 */
#[MapName(SnakeCaseMapper::class)]
#[Endpoint('assignments/auto/show', 'POST', AutoAssignmentStatusData::class, ApiEffect::Read)]
final class ShowAutoAssignmentPayload extends Data implements ApiPayload
{
    use NamesAutoAssignment;

    public function __construct(
        public readonly string $actorType,
        #[Ulid]
        public readonly string $actorId,
        #[Max(100)]
        public readonly string $assignableType,
    ) {}
}
