<?php

declare(strict_types=1);

namespace Domain\Books\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use App\Http\Pages\Contracts\ActionNotice;
use App\Http\Pages\Contracts\CreatedAddress;
use App\Http\Pages\Contracts\CreatedNotice;
use Domain\Books\Enums\BookType;
use Domain\Books\Models\BookChapter;
use Domain\Books\Models\BookPage;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Override;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A book as it is sent out.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class BookResource extends JournalResource implements ActionNotice, CreatedAddress, CreatedNotice
{
    /**
     * @param  string  $id
     * @param  string  $actorId
     * @param  Option<string>  $projectId
     * @param  int  $number
     * @param  string  $title
     * @param  Option<string>  $summary
     * @param  BookType  $type
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Collection<int, BookChapterResource>  $chapters
     * @param  Collection<int, BookChapterResource>  $chaptersFromLast
     * @param  Collection<int, BookChapterResource>  $chaptersInOrder
     * @param  Collection<int, BookChapterResource>  $chaptersWithDeleted
     * @param  Collection<int, BookChapterResource>  $chaptersWithPages
     * @param  Collection<int, BookChapterResource>  $chaptersWithTexts
     * @param  Collection<int, BookPageResource>  $pages
     * @param  Collection<int, BookPageResource>  $pagesInWriting
     * @param  Collection<int, BookPageResource>  $pagesWithDeleted
     * @param  Collection<int, BookPageResource>  $writtenPages
     */
    public function __construct(
        public readonly string $id, public readonly string $actorId, public readonly Option $projectId, public readonly int $number, public readonly string $title, public readonly Option $summary, public readonly BookType $type, public readonly Carbon $createdAt, public readonly Carbon $updatedAt, #[RelatedResourceOf(BookChapter::class)]
        #[DataCollectionOf(BookChapterResource::class)]
        public readonly Collection $chapters, #[RelatedResourceOf(BookChapter::class)]
        #[DataCollectionOf(BookChapterResource::class)]
        public readonly Collection $chaptersFromLast, #[RelatedResourceOf(BookChapter::class)]
        #[DataCollectionOf(BookChapterResource::class)]
        public readonly Collection $chaptersInOrder, #[RelatedResourceOf(BookChapter::class)]
        #[DataCollectionOf(BookChapterResource::class)]
        public readonly Collection $chaptersWithDeleted, #[RelatedResourceOf(BookChapter::class)]
        #[DataCollectionOf(BookChapterResource::class)]
        public readonly Collection $chaptersWithPages, #[RelatedResourceOf(BookChapter::class)]
        #[DataCollectionOf(BookChapterResource::class)]
        public readonly Collection $chaptersWithTexts, #[RelatedResourceOf(BookPage::class)]
        #[DataCollectionOf(BookPageResource::class)]
        public readonly Collection $pages, #[RelatedResourceOf(BookPage::class)]
        #[DataCollectionOf(BookPageResource::class)]
        public readonly Collection $pagesInWriting, #[RelatedResourceOf(BookPage::class)]
        #[DataCollectionOf(BookPageResource::class)]
        public readonly Collection $pagesWithDeleted, #[RelatedResourceOf(BookPage::class)]
        #[DataCollectionOf(BookPageResource::class)]
        public readonly Collection $writtenPages,
    ) {}

    /**
     * The notice that says the book is saved.
     */
    #[Override]
    public function actionNotice(): string
    {
        return __('books.resource.action_notice');
    }

    /**
     * The page of the book.
     */
    #[Override]
    public function createdAddress(): string
    {
        return route('books.show', $this->id);
    }

    /**
     * What the user reads once the book is created.
     */
    #[Override]
    public function createdNotice(): string
    {
        return __('books.resource.created_notice');
    }
}
