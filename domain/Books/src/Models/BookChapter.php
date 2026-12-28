<?php

declare(strict_types=1);

namespace Domain\Books\Models;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\ChildModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Books\Data\BookChapterData;
use Domain\Books\Data\CreateBookPageData;
use Domain\Books\Events\BookChapterCreated;
use Domain\Books\Events\BookChapterDeleted;
use Domain\Books\Events\BookChapterMoved;
use Domain\Books\Events\BookChapterPutBack;
use Domain\Books\Events\BookChapterUpdated;
use Domain\Books\Models\Concerns\Api\BookChapterRelationApi;
use Domain\Books\Models\Concerns\CanBePutBack;
use Domain\Books\Models\Concerns\StandsInOrder;
use Domain\Books\Resources\BookChapterResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Override;

/**
 * A chapter of a book, holding pages in order.
 *
 * @property string $id
 * @property string $book_id
 * @property string $title
 * @property int $position
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property ClearableOption<string> $deleted_at
 * @property ClearableOption<string> $deleter_id
 * @property-read Collection<int, BookPage> $pages
 * @property-read int|null $pages_count
 * @property-read Collection<int, BookPage> $pagesDeletedWithIt
 * @property-read int|null $pages_deleted_with_it_count
 * @property-read Collection<int, BookPage> $pagesFromLast
 * @property-read int|null $pages_from_last_count
 * @property-read Collection<int, BookPage> $pagesInOrder
 * @property-read int|null $pages_in_order_count
 * @property-read Book $root
 *
 * @method static \App\Engine\Domains\ModelQuery<static> inOrder()
 * @method static \App\Engine\Domains\ModelQuery<static> lastFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> onlyDeleted()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> withDeleted()
 * @method static \App\Engine\Domains\ModelQuery<static> withPageStarts()
 *
 * @mixin \Eloquent
 */
#[Table('book_chapters')]
final class BookChapter extends ChildModel
{
    use BookChapterRelationApi;
    use CanBePutBack;
    use StandsInOrder;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'deleted_at' => ClearableOption::class,
            'deleter_id' => ClearableOption::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A new chapter right after the other one, or the first when there is none. Made only by its book.
     *
     * @param  Book  $book
     * @param  Option<BookChapter>  $previous
     * @param  BookChapterData  $data
     * @return self
     */
    public static function create(Book $book, Option $previous, BookChapterData $data): self
    {
        $chapter = new self();

        $chapter->setBook($book);
        $chapter->fillFromData($data);
        $chapter->insertAmong($book->chapters()->getQuery(), $previous);

        $chapter->save();
        $chapter->raise(new BookChapterCreated($book->id, $chapter->id));

        return $chapter;
    }

    // ----------[ Mutations ]----------

    /**
     * Gives the chapter the new title.
     */
    public function updateWith(BookChapterData $data): void
    {
        $this->fillFromData($data);

        $this->save();

        $this->raise(new BookChapterUpdated($this->book_id, $this->id));
    }

    /**
     * Puts the chapter right after the other one, or before all others when there is none.
     *
     * @param  Book  $book
     * @param  Option<self>  $previous
     */
    public function moveAfter(Book $book, Option $previous = new None()): void
    {
        $this->insertAmong($book->chapters()->getQuery(), $previous);

        $this->save();

        $this->raise(new BookChapterMoved($this->book_id, $this->id));
    }

    /**
     * Adds a page right after the other one, or at the end of the chapter when there is none.
     *
     * @param  Actor  $actor
     * @param  CreateBookPageData  $data
     * @param  Option<BookPage>  $previous
     * @return BookPage
     */
    public function addPage(Actor $actor, CreateBookPageData $data, Option $previous = new None()): BookPage
    {
        return BookPage::create($this, $actor, $previous->orElse($this->firstPagesFromLast()), $data);
    }

    /**
     * Takes the chapter with every page in it out of the book, from where it can be put back.
     */
    public function removeBy(Actor $actor): void
    {
        $this->markDeleted($actor);

        foreach ($this->allPages() as $page) {
            $page->removeBy($actor);
        }

        $this->raise(new BookChapterDeleted($this->book_id, $this->id));
    }

    /**
     * Puts the deleted chapter back in its book, without its pages. Called only by its book.
     */
    public function putBack(): void
    {
        $this->makeRoomAmong($this->root->chapters()->getQuery());

        $this->clearDeletion();

        $this->raise(new BookChapterPutBack($this->book_id, $this->id));
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<Book, $this>
     */
    #[Override]
    public function root(): BelongsTo
    {
        return $this->belongsTo(Book::class, 'book_id');
    }

    /**
     * The pages of the chapter.
     *
     * @return HasMany<BookPage, $this>
     */
    public function pages(): HasMany
    {
        return $this->hasMany(BookPage::class, 'chapter_id')->chaperone('chapter');
    }

    /**
     * The pages of the chapter in their order.
     *
     * @return HasMany<BookPage, $this>
     */
    public function pagesInOrder(): HasMany
    {
        return $this->pages()->inOrder();
    }

    /**
     * The pages of the chapter, the last first.
     *
     * @return HasMany<BookPage, $this>
     */
    public function pagesFromLast(): HasMany
    {
        return $this->pages()->lastFirst();
    }

    /**
     * The pages that were deleted with this deleted chapter.
     *
     * @return HasMany<BookPage, $this>
     */
    public function pagesDeletedWithIt(): HasMany
    {
        return $this->pages()->deletedWithChapter();
    }

    // ----------[ Getters ]----------

    /**
     * The page of the chapter when it is the only one and has the title of the chapter, so the two read as one.
     *
     * @return Option<BookPage>
     */
    public function onlyPageOfItsName(): Option
    {
        if ($this->pagesInOrder->count() !== 1) {
            return new None();
        }

        return Option::fromValue($this->pagesInOrder->first())
            ->filter(fn (BookPage $page): bool => $page->title === $this->title);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): BookChapterResource
    {
        return BookChapterResource::from($this);
    }

    // ----------[ Scopes ]----------

    /**
     * Loads the pages of each chapter in their order, with only the start of their texts.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withPageStarts(Builder $query): void
    {
        $query->with(['pagesInOrder' => static fn (HasMany $pages): HasMany => $pages->withBodyStart()]);
    }
}
