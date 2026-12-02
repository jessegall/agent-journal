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
use Domain\Memory\Models\Memory;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Attributes\WithTransformer;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;

/**
 * Saves a memory for the caller, weighed by how long it must last.
 *
 * @implements ApiPayload<MemoryReference>
 */
#[MapName(SnakeCaseMapper::class)]
#[Endpoint('memory/save', 'POST', MemoryReference::class, ApiEffect::KeyedWrite, ReceiptOwner::CommandBus)]
final class SaveMemoryPayload extends Data implements ApiPayload
{
    public function __construct(
        public readonly string $text,
        #[Min(Memory::LIGHTEST), Max(Memory::HEAVIEST)]
        public readonly int $weight,
        #[LiteralTypeScriptType('string')]
        #[MapName('request_key'), WithCast(CallKeyCast::class), WithTransformer(CallKeyTransformer::class)]
        public readonly CallKey $requestKey,
    ) {}
}
