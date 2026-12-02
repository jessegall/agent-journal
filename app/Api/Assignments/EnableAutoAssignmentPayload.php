<?php

declare(strict_types=1);

namespace App\Api\Assignments;

use App\Api\Assignments\Concerns\NamesAssignmentCandidates;
use App\Api\Assignments\Concerns\NamesAutoAssignment;
use App\Api\Attributes\Endpoint;
use App\Api\Contracts\Domains\ApiPayload;
use App\Api\Data\AutoAssignmentChangeData;
use App\Api\Support\Casts\CallKeyCast;
use App\Api\Support\Transformers\CallKeyTransformer;
use App\Processes\Enums\ApiEffect;
use App\Processes\Enums\ReceiptOwner;
use App\Support\CallKey;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Attributes\Validation\Present;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Attributes\WithTransformer;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;

/**
 * Turns on an actor's auto-assignment of one kind of record from candidates.
 *
 * @implements ApiPayload<AutoAssignmentChangeData>
 */
#[MapName(SnakeCaseMapper::class)]
#[Endpoint(
    'assignments/auto/enable',
    'POST',
    AutoAssignmentChangeData::class,
    ApiEffect::KeyedWrite,
    ReceiptOwner::CommandBus,
)]
final class EnableAutoAssignmentPayload extends Data implements ApiPayload
{
    use NamesAssignmentCandidates;
    use NamesAutoAssignment;

    /**
     * @param  list<string>  $records
     */
    public function __construct(
        public readonly string $actorType,
        #[Ulid]
        public readonly string $actorId,
        #[Max(100)]
        public readonly string $assignableType,
        #[Max(100)]
        public readonly string $candidates,
        #[Present, Max(1000)]
        public readonly array $records,
        public readonly int $size,
        #[Min(0)]
        public readonly int $expectedRevision,
        #[Max(64)]
        public readonly string|null $target,
        #[LiteralTypeScriptType('string')]
        #[MapName('request_key'), WithCast(CallKeyCast::class), WithTransformer(CallKeyTransformer::class)]
        public readonly CallKey $requestKey,
    ) {}
}
