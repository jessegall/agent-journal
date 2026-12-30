<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The components shown under one heading.
 */
#[TypeScript]
final class SystemSectionData extends JournalData
{
    /**
     * @param  string  $name
     * @param  int  $count
     * @param  Option<string>  $moreHref
     * @param  list<SystemCardData>  $cards
     */
    public function __construct(
        public readonly string $name,
        public readonly int $count,
        public readonly Option $moreHref,
        #[DataCollectionOf(SystemCardData::class)]
        public readonly array $cards,
    ) {}
}
