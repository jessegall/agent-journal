<?php

declare(strict_types=1);

namespace App\Api\Assignments;

use App\Api\Assignments\Concerns\NamesAssignedRecord;
use App\Api\Assignments\Concerns\NamesExpectedAssignment;
use App\Api\Attributes\Endpoint;
use App\Api\Contracts\Domains\ApiPayload;
use App\Api\Data\AssignmentResultData;
use App\Api\Support\Casts\CallKeyCast;
use App\Api\Support\Transformers\CallKeyTransformer;
use App\Processes\Enums\ApiEffect;
use App\Processes\Enums\ReceiptOwner;
use App\Support\CallKey;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Attributes\WithTransformer;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;

/**
 * Takes a record from the holder its caller read.
 *
 * @implements ApiPayload<AssignmentResultData>
 */
#[MapName(SnakeCaseMapper::class)]
#[Endpoint(
    'assignments/unassign',
    'POST',
    AssignmentResultData::class,
    ApiEffect::KeyedWrite,
    ReceiptOwner::CommandBus,
)]
final class UnassignRecordPayload extends Data implements ApiPayload
{
    use NamesAssignedRecord;
    use NamesExpectedAssignment;

    public function __construct(
        #[Max(100)]
        public readonly string $recordType,
        #[Ulid]
        public readonly string $recordId,
        #[Ulid]
        public readonly string $assignmentId,
        public readonly string $holderType,
        #[Ulid]
        public readonly string $holderId,
        #[LiteralTypeScriptType('string')]
        #[MapName('request_key'), WithCast(CallKeyCast::class), WithTransformer(CallKeyTransformer::class)]
        public readonly CallKey $requestKey,
    ) {}
}
