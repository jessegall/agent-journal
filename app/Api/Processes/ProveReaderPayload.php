<?php

declare(strict_types=1);

namespace App\Api\Processes;

use App\Api\Attributes\Endpoint;
use App\Api\Attributes\InPath;
use App\Api\Contracts\Domains\ApiPayload;
use App\Api\Support\Casts\CallKeyCast;
use App\Api\Support\Transformers\CallKeyTransformer;
use App\Processes\Enums\ApiEffect;
use App\Processes\Enums\ReceiptOwner;
use App\Support\CallKey;
use Spatie\LaravelData\Attributes\FromRouteParameter;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Attributes\WithTransformer;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;

/**
 * Replays a draft reader over sample runs to prove it.
 *
 * @implements ApiPayload<ReaderProofStarted>
 */
#[Endpoint(
    'processes/requests/{commandRequest}/proofs',
    'POST',
    ReaderProofStarted::class,
    ApiEffect::KeyedWrite,
    ReceiptOwner::CommandBus,
)]
final class ProveReaderPayload extends Data implements ApiPayload
{
    /**
     * @param  list<string>  $runs
     */
    public function __construct(
        #[InPath, FromRouteParameter('commandRequest')]
        public readonly string $commandRequest,
        #[MapName('reader_revision'), Max(64)]
        public readonly string $readerRevision,
        #[Min(1), Max(20)]
        public readonly array $runs,
        #[LiteralTypeScriptType('string')]
        #[MapName('request_key'), WithCast(CallKeyCast::class), WithTransformer(CallKeyTransformer::class)]
        public readonly CallKey $requestKey,
    ) {}
}
