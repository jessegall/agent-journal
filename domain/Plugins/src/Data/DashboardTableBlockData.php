<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Plugins\Enums\DashboardBlockType;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Entries under named columns, twenty at a time.
 */
#[TypeScript]
final class DashboardTableBlockData extends DashboardBlockData
{
    #[Computed]
    #[Override]
    #[LiteralTypeScriptType("'".DashboardBlockType::Table->value."'")]
    public DashboardBlockType $type {
        get => DashboardBlockType::Table;
    }

    /**
     * @param  list<DashboardColumnData>  $columns
     * @param  list<array<string, float|int|string|null>>  $entries  a value for each column, and the page it opens
     * @param  Option<string>  $title
     * @param  bool  $isSortable
     */
    public function __construct(
        #[DataCollectionOf(DashboardColumnData::class)]
        public readonly array $columns,
        #[LiteralTypeScriptType('Record<string, string | number | null>[]')]
        public readonly array $entries,
        public readonly Option $title = new None(),
        public readonly bool $isSortable = true,
    ) {}
}
