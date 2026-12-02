<?php

declare(strict_types=1);

namespace App\Api\Records;

use App\Api\Attributes\Endpoint;
use App\Api\Contracts\Domains\ApiPayload;
use App\Api\Support\Casts\CallKeyCast;
use App\Api\Support\Transformers\CallKeyTransformer;
use App\Processes\Enums\ApiEffect;
use App\Processes\Enums\ReceiptOwner;
use App\Support\CallKey;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Attributes\WithTransformer;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;

/**
 * Removes the link between two records; both records stay.
 *
 * @implements ApiPayload<LinkChanged>
 */
#[Endpoint('links/remove', 'POST', LinkChanged::class, ApiEffect::KeyedWrite, ReceiptOwner::CommandBus)]
final class RemoveLinkPayload extends Data implements ApiPayload
{
    public function __construct(
        #[Max(64)]
        public readonly string $source,
        #[Max(64)]
        public readonly string $target,
        #[LiteralTypeScriptType('string')]
        #[MapName('request_key'), WithCast(CallKeyCast::class), WithTransformer(CallKeyTransformer::class)]
        public readonly CallKey $requestKey,
    ) {}
}
