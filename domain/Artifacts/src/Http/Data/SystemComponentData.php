<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One component: its drawings, its siblings and what its README says.
 */
#[TypeScript]
final class SystemComponentData extends JournalData
{
    /**
     * @param  string  $name
     * @param  Option<string>  $summary
     * @param  string  $group
     * @param  int  $groupCount
     * @param  string  $allHref
     * @param  int  $total
     * @param  list<SystemSiblingData>  $siblings
     * @param  list<SystemThemeFrameData>  $frames
     * @param  list<SystemTextData>  $sections
     */
    public function __construct(
        public readonly string $name,
        public readonly Option $summary,
        public readonly string $group,
        public readonly int $groupCount,
        public readonly string $allHref,
        public readonly int $total,
        #[DataCollectionOf(SystemSiblingData::class)]
        public readonly array $siblings,
        #[DataCollectionOf(SystemThemeFrameData::class)]
        public readonly array $frames,
        #[DataCollectionOf(SystemTextData::class)]
        public readonly array $sections,
    ) {}
}
