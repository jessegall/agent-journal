<?php

declare(strict_types=1);

namespace App\Scripts\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class ScriptTemplateChoices extends Data
{
    /**
     * @param  list<ScriptTemplateChoice>  $saved
     * @param  list<ScriptTemplateChoice>  $examples
     */
    public function __construct(
        #[DataCollectionOf(ScriptTemplateChoice::class)]
        public readonly array $saved,
        #[DataCollectionOf(ScriptTemplateChoice::class)]
        public readonly array $examples,
        public readonly int $page,
        public readonly bool $hasMore,
    ) {}
}
