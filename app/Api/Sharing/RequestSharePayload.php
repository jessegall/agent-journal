<?php

declare(strict_types=1);

namespace App\Api\Sharing;

use App\Api\Attributes\Endpoint;
use App\Api\Contracts\Domains\ApiPayload;
use App\Api\Data\ShareProposalStatusData;
use App\Api\Support\Casts\CallKeyCast;
use App\Api\Support\Transformers\CallKeyTransformer;
use App\Processes\Enums\ApiEffect;
use App\Processes\Enums\ReceiptOwner;
use App\Support\CallKey;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\Validation\Regex;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Attributes\WithTransformer;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;

/**
 * Proposes sharing a record; its owner approves it. The request key keeps a retry one proposal.
 *
 * @implements ApiPayload<ShareProposalStatusData>
 */
#[Endpoint('sharing/request', 'POST', ShareProposalStatusData::class, ApiEffect::KeyedWrite, ReceiptOwner::CommandBus)]
final class RequestSharePayload extends Data implements ApiPayload
{
    public function __construct(
        #[Regex('/^[a-z][a-z-]*$/')]
        public readonly string $alias,
        #[Regex('/^[1-9][0-9]{0,18}$/')]
        public readonly string $number,
        #[LiteralTypeScriptType('string')]
        #[MapName('request_key'), WithCast(CallKeyCast::class), WithTransformer(CallKeyTransformer::class)]
        public readonly CallKey $requestKey,
    ) {}
}
