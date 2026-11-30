<?php

declare(strict_types=1);

namespace App\Http\Components\List;

use App\Http\Components\Collection\LayoutRowData;
use App\Http\Components\Layout\LayoutPartData;

use App\Web\Creation\Buildable;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;

final class LayoutTableData extends Data
{
    /** @use Buildable<LayoutTableDataFields> */
    use Buildable;

    public const string ROWS_KEY = 'rows';

    protected const string FIELDS = LayoutTableDataFields::class;

    /** @param list<LayoutRowData> $rows */
    public function __construct(
        #[DataCollectionOf(LayoutRowData::class)]
        public readonly array $rows,
    ) {}

    /** @return list<LayoutPartData> */
    public function parts(): array
    {
        $parts = [];

        foreach (array_chunk($this->rows, LayoutPartData::ROW_LIMIT) as $index => $rows) {
            $key = $index === 0 ? self::ROWS_KEY : "rows-{$index}";
            $parts[] = LayoutPartData::build()->asCollection()->key($key)->style('list')->rows($rows)->finish();
        }

        return $parts;
    }
}
