<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use Illuminate\Pagination\Paginator;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * @deprecated
 */
#[TypeScript]
final class SavedTemplatesData extends Data
{
    /**
     * @param  Paginator<int, ScriptTemplateChoice>  $saved
     */
    public function __construct(
        public readonly string $search,
        #[DataCollectionOf(ScriptTemplateChoice::class)]
        #[LiteralTypeScriptType(
            '{ data: %Choice%[]; meta: { current_page: number; prev_page_url: string | null; next_page_url: string | null }; links: unknown[] }',
            references: ['Choice' => ScriptTemplateChoice::class],
        )]
        public readonly Paginator $saved,
    ) {}
}
