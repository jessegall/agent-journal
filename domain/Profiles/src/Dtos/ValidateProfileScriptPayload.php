<?php

declare(strict_types=1);

namespace Domain\Profiles\Dtos;

use App\Deprecated\Sessions\Support\StartProfileKey;
use Domain\Scripts\Data\ScriptSource;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Sometimes;
use Spatie\LaravelData\Dto;

/**
 * @deprecated
 */
final class ValidateProfileScriptPayload extends Dto
{
    /**
     * @param  array  $commands  A profile with no commands sends none, so a form leaves the field out.
     * @param  array<string, mixed>  $commands
     */
    public function __construct(
        #[Max(64)]
        public readonly StartProfileKey $profile,
        #[Max(ScriptSource::BYTE_LIMIT)]
        public readonly string $source,
        #[Sometimes]
        public readonly array $commands = [],
    ) {}

    public function scriptSource(): ScriptSource
    {
        return ScriptSource::fromDefinitions($this->source, $this->commands);
    }
}
