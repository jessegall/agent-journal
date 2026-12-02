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
use Domain\Documents\Api\Concerns\NamesDraft;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Attributes\WithTransformer;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;

/**
 * Closes the caller's draft, publishing it as a revision when it changed.
 *
 * @implements ApiPayload<DraftClosed>
 */
#[Endpoint('docs/close', 'POST', DraftClosed::class, ApiEffect::KeyedWrite, ReceiptOwner::CommandBus)]
final class CloseDocumentPayload extends Data implements ApiPayload
{
    use NamesDraft;

    public function __construct(
        #[Max(32)]
        public readonly string $number,
        #[Max(64)]
        public readonly string $token,
        #[LiteralTypeScriptType('string')]
        #[MapName('request_key'), WithCast(CallKeyCast::class), WithTransformer(CallKeyTransformer::class)]
        public readonly CallKey $requestKey,
        #[Min(1)]
        public readonly int|null $version = null,
    ) {}
}
