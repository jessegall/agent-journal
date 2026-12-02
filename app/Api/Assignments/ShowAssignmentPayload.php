<?php

declare(strict_types=1);

namespace App\Api\Assignments;

use App\Api\Assignments\Concerns\NamesAssignedRecord;
use App\Api\Attributes\Endpoint;
use App\Api\Contracts\Domains\ApiPayload;
use App\Assignments\Data\RecordHolderData;
use App\Processes\Enums\ApiEffect;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * Reads who holds one record.
 *
 * @implements ApiPayload<RecordHolderData>
 */
#[MapName(SnakeCaseMapper::class)]
#[Endpoint('assignments/show', 'POST', RecordHolderData::class, ApiEffect::Read)]
final class ShowAssignmentPayload extends Data implements ApiPayload
{
    use NamesAssignedRecord;

    public function __construct(
        #[Max(100)]
        public readonly string $recordType,
        #[Ulid]
        public readonly string $recordId,
    ) {}
}
