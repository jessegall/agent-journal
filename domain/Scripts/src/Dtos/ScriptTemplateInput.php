<?php

declare(strict_types=1);

namespace Domain\Scripts\Dtos;

use Domain\Scripts\Data\ScriptSource;
use Domain\Scripts\Models\ScriptTemplate;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Dto;

/**
 * @deprecated
 */
final class ScriptTemplateInput extends Dto
{
    /**
     * @param  array<string, mixed>  $commands
     */
    public function __construct(
        #[Max(ScriptTemplate::NAME_LIMIT)]
        public readonly string $name,
        #[Max(ScriptTemplate::DESCRIPTION_LIMIT)]
        public readonly string $description,
        #[Max(ScriptSource::BYTE_LIMIT)]
        public readonly string $source,
        public readonly array $commands = [],
    ) {}

    public function scriptSource(): ScriptSource
    {
        return ScriptSource::fromDefinitions($this->source, $this->commands);
    }
}
