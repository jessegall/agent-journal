<?php

declare(strict_types=1);

namespace App\Http\Components\Collection;

use App\Exceptions\LayoutRefused;
use App\Http\Components\Collection\Enums\CollectionStyle;
use App\Http\Components\Component\Component;
use App\Web\Creation\Buildable;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The keyed rows of a list, of facts or of choices; a longer list than the row limit is paged by its reader.
 */
#[TypeScript]
final class LayoutCollection extends Component
{
    /** @use Buildable<LayoutCollectionFields> */
    use Buildable;

    /**
     * The most rows one collection holds; a longer list is paged by its reader.
     */
    public const int ROW_LIMIT = 100;

    protected const string FIELDS = LayoutCollectionFields::class;

    protected const string RENDERER = 'components/Collection/LayoutCollection';

    /** @param list<LayoutRowData> $rows */
    public function __construct(
        string $key,
        public readonly CollectionStyle $style,
        #[DataCollectionOf(LayoutRowData::class)]
        public readonly array $rows = [],
    ) {
        parent::__construct($key);
    }

    public function builtChildren(): iterable
    {
        foreach ($this->rows as $row) {
            foreach ($row->parts() as $part) {
                yield "{$row->key}.{$part->key}" => $part;
            }
        }
    }

    public function assertContent(string $path, bool $isInForm): void
    {
        if (count($this->rows) > self::ROW_LIMIT) {
            throw LayoutRefused::tooManyRows($path, count($this->rows), self::ROW_LIMIT);
        }
    }
}
