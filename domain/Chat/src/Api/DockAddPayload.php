<?php

declare(strict_types=1);

namespace Domain\Chat\Api;

use App\Api\Attributes\Endpoint;
use App\Api\Contracts\Domains\ApiPayload;
use App\Api\Support\Casts\CallKeyCast;
use App\Api\Support\Transformers\CallKeyTransformer;
use App\Processes\Enums\ApiEffect;
use App\Processes\Enums\ReceiptOwner;
use App\Support\CallKey;
use Domain\Chat\Data\DockAnswerData;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Attributes\WithTransformer;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;

/**
 * Docks a source in one of the calling agent's conversations, named or the only one it has.
 *
 * @implements ApiPayload<DockAnswerData>
 */
#[Endpoint('chat/dock/add', 'POST', DockAnswerData::class, ApiEffect::KeyedWrite, ReceiptOwner::CommandBus)]
final class DockAddPayload extends Data implements ApiPayload
{
    public function __construct(
        public readonly string $type,
        public readonly string $id,
        public readonly string|null $chat,
        #[LiteralTypeScriptType('string')]
        #[MapName('request_key'), WithCast(CallKeyCast::class), WithTransformer(CallKeyTransformer::class)]
        public readonly CallKey $requestKey,
    ) {}
}
