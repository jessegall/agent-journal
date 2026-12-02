<?php

declare(strict_types=1);

namespace Domain\Memory\Api;

use App\Api\Attributes\Endpoint;
use App\Api\Contracts\Domains\ApiPayload;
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
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;

/**
 * Removes a memory of the caller.
 *
 * @implements ApiPayload<MemoryReference>
 */
#[MapName(SnakeCaseMapper::class)]
#[Endpoint('memory/remove', 'POST', MemoryReference::class, ApiEffect::KeyedWrite, ReceiptOwner::CommandBus)]
final class RemoveMemoryPayload extends Data implements ApiPayload
{
    public function __construct(
        #[Ulid]
        public readonly string $memoryId,
        #[LiteralTypeScriptType('string')]
        #[MapName('request_key'), WithCast(CallKeyCast::class), WithTransformer(CallKeyTransformer::class)]
        public readonly CallKey $requestKey,
    ) {}
}
