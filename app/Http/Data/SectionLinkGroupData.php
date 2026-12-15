<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A labelled group of section links.
 */
#[TypeScript]
final class SectionLinkGroupData extends JournalData
{
    /**
     * @param  string  $label
     * @param  list<SectionLinkData>  $links
     */
    public function __construct(
        public readonly string $label,
        #[DataCollectionOf(SectionLinkData::class)]
        public readonly array $links,
    ) {}
}
