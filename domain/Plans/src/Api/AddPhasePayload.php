<?php

declare(strict_types=1);

namespace Domain\Plans\Api;

use App\Api\Attributes\Endpoint;
use App\Api\Contracts\Domains\ApiPayload;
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
 * Adds a phase at the end of a plan.
 *
 * @implements ApiPayload<PhaseNamed>
 */
#[MapName(SnakeCaseMapper::class)]
#[Endpoint('plans/phases/create', 'POST', PhaseNamed::class, ApiEffect::KeyedWrite, ReceiptOwner::CommandBus)]
final class AddPhasePayload extends Data implements ApiPayload
{
    public function __construct(
        #[Ulid]
        public readonly string $planId,
        #[Max(240)]
        public readonly string $title,
        #[LiteralTypeScriptType('string')]
        #[MapName('request_key'), WithCast(CallKeyCast::class), WithTransformer(CallKeyTransformer::class)]
        public readonly CallKey $requestKey,
    ) {}
}
