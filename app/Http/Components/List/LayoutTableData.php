<?php

declare(strict_types=1);

namespace App\Http\Components\List;

use App\Http\Components\Collection\Enums\CollectionStyle;
use App\Http\Components\Collection\LayoutCollection;
use App\Http\Components\Collection\LayoutRowData;
use App\Http\Components\Component\Component;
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

    /** @return list<Component> */
    public function parts(): array
    {
        $parts = [];

        foreach (array_chunk($this->rows, LayoutCollection::ROW_LIMIT) as $index => $rows) {
            $key = $index === 0 ? self::ROWS_KEY : "rows-{$index}";
            $parts[] = LayoutCollection::build()->key($key)->style(CollectionStyle::List)->rows($rows)->finish();
        }

        return $parts;
    }
}
