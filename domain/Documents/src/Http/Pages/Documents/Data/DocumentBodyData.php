<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages\Documents\Data;

use Domain\Documents\Data\DocumentBlockData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A document's text with the revision it belongs to: its numbered blocks, each with the lines it came from.
 *
 * @deprecated
 */
#[TypeScript]
final class DocumentBodyData extends Data
{
    /**
     * @param  list<DocumentBlockData>  $blocks
     */
    public function __construct(
        public readonly string $revision,
        #[DataCollectionOf(DocumentBlockData::class)]
        public readonly array $blocks,
    ) {}
}
