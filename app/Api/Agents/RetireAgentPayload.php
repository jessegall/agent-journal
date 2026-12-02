<?php

declare(strict_types=1);

namespace App\Api\Agents;

use App\Api\Attributes\Endpoint;
use App\Api\Contracts\Domains\ApiPayload;
use App\Api\Data\AssignmentResultData;
use App\Api\Support\Casts\CallKeyCast;
use App\Api\Support\Transformers\CallKeyTransformer;
use App\Processes\Enums\ApiEffect;
use App\Processes\Enums\ReceiptOwner;
use App\Support\CallKey;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Attributes\WithTransformer;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;

/**
 * Retires the named agent for good, releasing everything it held; the caller is never the subject.
 *
 * @implements ApiPayload<AssignmentResultData>
 */
#[Endpoint('agents/retire', 'POST', AssignmentResultData::class, ApiEffect::KeyedWrite, ReceiptOwner::CommandBus)]
final class RetireAgentPayload extends Data implements ApiPayload
{
    public function __construct(
        #[Ulid]
        public readonly string $agentId,
        #[LiteralTypeScriptType('string')]
        #[MapName('request_key'), WithCast(CallKeyCast::class), WithTransformer(CallKeyTransformer::class)]
        public readonly CallKey $requestKey,
    ) {}
}
