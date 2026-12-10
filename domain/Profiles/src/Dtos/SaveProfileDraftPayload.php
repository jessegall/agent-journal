<?php

declare(strict_types=1);

namespace Domain\Profiles\Dtos;

use App\Deprecated\Data\Casts\CallKeyCast;
use App\Deprecated\Data\Transformers\CallKeyTransformer;
use App\Deprecated\Sessions\Support\StartProfileKey;
use App\Deprecated\Support\CallKey;
use Domain\Scripts\Data\ScriptSource;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Attributes\WithTransformer;
use Spatie\LaravelData\Dto;

/**
 * @deprecated
 */
final class SaveProfileDraftPayload extends Dto
{
    /**
     * @param  array<string, mixed>  $commands
     */
    public function __construct(
        #[MapName('request_key'), WithCast(CallKeyCast::class), WithTransformer(CallKeyTransformer::class)]
        public readonly CallKey $requestKey,
        #[Max(64)]
        public readonly StartProfileKey $profile,
        public readonly int $expectedRevision,
        #[Max(ScriptSource::BYTE_LIMIT)]
        public readonly string $source,
        public readonly array $commands = [],
    ) {}

    public function scriptSource(): ScriptSource
    {
        return ScriptSource::fromDefinitions($this->source, $this->commands);
    }
}
