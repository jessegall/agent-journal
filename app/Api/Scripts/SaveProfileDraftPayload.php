<?php

declare(strict_types=1);

namespace App\Api\Scripts;

use App\Api\Attributes\Endpoint;
use App\Api\Contracts\Domains\ApiPayload;
use App\Api\Support\Casts\CallKeyCast;
use App\Api\Support\Transformers\CallKeyTransformer;
use App\Processes\Enums\ApiEffect;
use App\Processes\Enums\ReceiptOwner;
use App\Profiles\Data\ProfileDraftData;
use App\Profiles\Data\ProfileKey;
use App\Scripts\Data\ScriptSource;
use App\Support\CallKey;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Attributes\WithTransformer;
use Spatie\LaravelData\Data;

/**
 * @implements ApiPayload<ProfileDraftData>
 */
#[Endpoint('profiles/draft/save', 'POST', ProfileDraftData::class, ApiEffect::KeyedWrite, ReceiptOwner::CommandBus)]
final class SaveProfileDraftPayload extends Data implements ApiPayload
{
    /**
     * @param  array<string, mixed>  $commands
     */
    public function __construct(
        #[MapName('request_key'), WithCast(CallKeyCast::class), WithTransformer(CallKeyTransformer::class)]
        public readonly CallKey $requestKey,
        #[Max(64)]
        public readonly string $profile,
        public readonly int $expectedRevision,
        #[Max(ScriptSource::BYTE_LIMIT)]
        public readonly string $source,
        public readonly array $commands = [],
    ) {}

    public function profileKey(): ProfileKey
    {
        return ProfileKey::fromString($this->profile);
    }

    public function scriptSource(): ScriptSource
    {
        return ScriptSource::fromDefinitions($this->source, $this->commands);
    }
}
