<?php

declare(strict_types=1);

namespace Domain\Documents\Api;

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
 * Opens a draft of a document for the caller to edit.
 *
 * @implements ApiPayload<DraftHeld>
 */
#[Endpoint('docs/open', 'POST', DraftHeld::class, ApiEffect::KeyedWrite, ReceiptOwner::CommandBus)]
final class OpenDocumentPayload extends Data implements ApiPayload
{
    public function __construct(
        #[Max(32)]
        public readonly string $number,
        #[LiteralTypeScriptType('string')]
        #[MapName('request_key'), WithCast(CallKeyCast::class), WithTransformer(CallKeyTransformer::class)]
        public readonly CallKey $requestKey,
        #[MapName('expected_revision')]
        public readonly int|null $expectedRevision = null,
    ) {}
}
