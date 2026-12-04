<?php

declare(strict_types=1);

namespace App\Scripts\Dtos;

use App\Scripts\Data\ScriptSource;
use App\Scripts\Models\ScriptTemplate;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Dto;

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
