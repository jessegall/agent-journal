<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The components of a design system, in groups or as found by a search.
 */
#[TypeScript]
final class SystemListingData extends JournalData
{
    /**
     * @param  list<SystemThemeData>  $themes
     * @param  int  $total
     * @param  list<SystemGroupData>  $groups
     * @param  list<SystemSectionData>  $sections
     * @param  Option<string>  $group
     * @param  Option<string>  $search
     */
    public function __construct(
        #[DataCollectionOf(SystemThemeData::class)]
        public readonly array $themes,
        public readonly int $total,
        #[DataCollectionOf(SystemGroupData::class)]
        public readonly array $groups,
        #[DataCollectionOf(SystemSectionData::class)]
        public readonly array $sections,
        public readonly Option $group,
        public readonly Option $search,
    ) {}
}
