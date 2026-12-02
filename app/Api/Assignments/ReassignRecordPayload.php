<?php

declare(strict_types=1);

namespace App\Api\Assignments;

use App\Api\Assignments\Concerns\NamesAssignedRecord;
use App\Api\Assignments\Concerns\NamesExpectedAssignment;
use App\Api\Assignments\Concerns\NamesRecipient;
use App\Api\Attributes\Endpoint;
use App\Api\Contracts\Domains\ApiPayload;
use App\Assignments\Data\AssignmentResultData;
use App\Processes\Enums\ApiEffect;
use App\Processes\Enums\ReceiptOwner;
use App\Support\CallKey;
use App\Support\Casts\CallKeyCast;
use App\Support\Transformers\CallKeyTransformer;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Attributes\WithTransformer;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;

/**
 * Moves a record from the holder its caller read to a new one.
 *
 * @implements ApiPayload<AssignmentResultData>
 */
#[MapName(SnakeCaseMapper::class)]
#[Endpoint(
    'assignments/reassign',
    'POST',
    AssignmentResultData::class,
    ApiEffect::KeyedWrite,
    ReceiptOwner::CommandBus,
)]
final class ReassignRecordPayload extends Data implements ApiPayload
{
    use NamesAssignedRecord;
    use NamesExpectedAssignment;
    use NamesRecipient;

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
        public readonly string $recipientType,
        #[Ulid]
        public readonly string $recipientId,
        #[LiteralTypeScriptType('string')]
        #[MapName('request_key'), WithCast(CallKeyCast::class), WithTransformer(CallKeyTransformer::class)]
        public readonly CallKey $requestKey,
    ) {}
}
