<?php

declare(strict_types=1);

namespace Domain\Books\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use App\Http\Pages\Contracts\ActionNotice;
use Domain\Books\Enums\BookPageStatus;
use Domain\Books\Models\Book;
use Domain\Books\Models\BookChapter;
use Domain\Books\Models\BookPageReading;
use Domain\Books\Models\BookPageRevision;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Override;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A page of a book as it is sent out.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class BookPageResource extends JournalResource implements ActionNotice
{
    /**
     * @param  string  $id
     * @param  string  $bookId
     * @param  string  $chapterId
     * @param  Option<string>  $deleterId
     * @param  int  $position
     * @param  string  $title
     * @param  Option<string>  $body
     * @param  BookPageStatus  $status
     * @param  int  $textVersion
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<string>  $deletedAt
     * @param  Option<BookResource>  $book
     * @param  Option<BookChapterResource>  $chapter
     * @param  Collection<int, BookPageReadingResource>  $readings
     * @param  Collection<int, BookPageRevisionResource>  $revisions
     */
    public function __construct(
        public readonly string $id,
        public readonly string $bookId,
        public readonly string $chapterId,
        public readonly Option $deleterId,
        public readonly int $position,
        public readonly string $title,
        public readonly Option $body,
        public readonly BookPageStatus $status,
        public readonly int $textVersion,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly Option $deletedAt,
        #[RelatedResourceOf(Book::class)]
        public readonly Option $book,
        #[RelatedResourceOf(BookChapter::class)]
        public readonly Option $chapter,
        #[RelatedResourceOf(BookPageReading::class)]
        #[DataCollectionOf(BookPageReadingResource::class)]
        public readonly Collection $readings,
        #[RelatedResourceOf(BookPageRevision::class)]
        #[DataCollectionOf(BookPageRevisionResource::class)]
        public readonly Collection $revisions,
    ) {}

    /**
     * The notice that says the page is saved.
     */
    #[Override]
    public function actionNotice(): string
    {
        return __('books.page_resource.action_notice');
    }
}
