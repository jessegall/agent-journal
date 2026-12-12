<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\DataBuilder;

use App\Engine\Data\Attributes\Buildable;
use App\Engine\Data\JournalData;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Tests\Fixtures\RefactorTools\DataBuilder\Builders\ShelfDataBuilder;

/**
 * A shelf's values, built through its builder.
 */
#[Buildable]
final class ShelfData extends JournalData
{
    use ShelfDataBuilder;
    /**
     * @param  list<BookData>  $books
     * @param  Option<string>  $label
     * @param  list<string>  $tags
     */
    public function __construct(
        public readonly string $title,
        #[DataCollectionOf(BookData::class)]
        public readonly array $books,
        public readonly Option $label,
        public readonly array $tags,
        public readonly int|null $floor = null,
    ) {}
}
