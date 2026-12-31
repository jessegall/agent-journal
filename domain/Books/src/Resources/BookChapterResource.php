<?php

declare(strict_types=1);

namespace Domain\Books\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Domain\Books\Models\Book;
use Domain\Books\Models\BookPage;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A chapter of a book as it is sent out.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class BookChapterResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $bookId
     * @param  Option<string>  $deleterId
     * @param  string  $title
     * @param  int  $position
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<string>  $deletedAt
     * @param  Collection<int, BookPageResource>  $pages
     * @param  Collection<int, BookPageResource>  $pagesDeletedWithIt
     * @param  Collection<int, BookPageResource>  $pagesFromLast
     * @param  Collection<int, BookPageResource>  $pagesInOrder
     * @param  Option<BookResource>  $root
     */
    public function __construct(
        public readonly string $id,
        public readonly string $bookId,
        public readonly Option $deleterId,
        public readonly string $title,
        public readonly int $position,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly Option $deletedAt,
        #[RelatedResourceOf(BookPage::class)]
        #[DataCollectionOf(BookPageResource::class)]
        public readonly Collection $pages,
        #[RelatedResourceOf(BookPage::class)]
        #[DataCollectionOf(BookPageResource::class)]
        public readonly Collection $pagesDeletedWithIt,
        #[RelatedResourceOf(BookPage::class)]
        #[DataCollectionOf(BookPageResource::class)]
        public readonly Collection $pagesFromLast,
        #[RelatedResourceOf(BookPage::class)]
        #[DataCollectionOf(BookPageResource::class)]
        public readonly Collection $pagesInOrder,
        #[RelatedResourceOf(Book::class)]
        public readonly Option $root,
    ) {}
}
