<?php

declare(strict_types=1);

namespace App\Deprecated\Records\Data;

use App\Deprecated\Support\Text\Data\Section;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One page of a text version's sections in order, and the section number to read on after when there are more.
 *
 * @deprecated
 */
#[TypeScript]
final class TextSectionPage extends Data
{
    /**
     * @param  list<Section>  $sections
     */
    public function __construct(
        #[MapName('items')]
        #[DataCollectionOf(Section::class)]
        public readonly array $sections,
        public readonly int|null $nextAfterSection = null,
    ) {}
}
