<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use Illuminate\Pagination\Paginator;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class ScriptTemplateChoiceList extends Data
{
    /**
     * @param  Paginator<int, ScriptTemplateChoice>  $saved
     * @param  list<ScriptTemplateChoice>  $examples
     */
    public function __construct(
        #[DataCollectionOf(ScriptTemplateChoice::class)]
        #[LiteralTypeScriptType(
            '{ data: %Choice%[]; meta: { prev_page_url: string | null; next_page_url: string | null }; links: unknown[] }',
            references: ['Choice' => ScriptTemplateChoice::class],
        )]
        public readonly Paginator $saved,
        #[DataCollectionOf(ScriptTemplateChoice::class)]
        public readonly array $examples,
    ) {}
}
