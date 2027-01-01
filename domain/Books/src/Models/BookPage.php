<?php

declare(strict_types=1);

namespace Domain\Books\Models;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Attributes\TextColumns;
use App\Engine\Domains\Concerns\KeepsRevisions;
use App\Engine\Domains\Concerns\MatchesWords;
use App\Engine\Domains\Contracts\AddressedRecord;
use App\Engine\Domains\Contracts\WrittenText;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\Attributes\ListedWithin;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Engine\Records\RecordReference;
use App\Engine\Search\Attributes\FoundAs;
use App\Engine\Search\Attributes\Searchable;
use App\Engine\Search\Contracts\SearchableRecord;
use App\Engine\Search\SearchHit;
use App\Enums\Icon;
use App\Http\Data\Reading\ReadingMark;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\ReadableRecord;
use App\Http\Support\ReadingText;
use Domain\Books\Data\BookPageReaderData;
use Domain\Books\Data\CreateBookPageData;
use Domain\Books\Data\UpdateBookPageData;
use Domain\Books\Enums\BookPageStatus;
use Domain\Books\Events\BookPageCreated;
use Domain\Books\Events\BookPageDeleted;
use Domain\Books\Events\BookPageEvent;
use Domain\Books\Events\BookPageMoved;
use Domain\Books\Events\BookPagePutBack;
use Domain\Books\Events\BookPageRestored;
use Domain\Books\Events\BookPagesEvent;
use Domain\Books\Events\BookPageUpdated;
use Domain\Books\Exceptions\BookRefused;
use Domain\Books\Models\Concerns\Api\BookPageRelationApi;
use Domain\Books\Models\Concerns\CanBePutBack;
use Domain\Books\Models\Concerns\StandsInOrder;
use Domain\Books\Resources\BookPageResource;
use Domain\Comments\Attributes\TakesComments;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Override;

/**
 * A page of a book: a text of its own, with its comments and every revision it had, at a place in a chapter. It is found,
 * shared and handed over with its book.
 *
 * @property string $id
 * @property string $book_id
 * @property string $chapter_id
 * @property int $position
 * @property string $title
 * @property ClearableOption<string> $body
 * @property BookPageStatus $status
 * @property int $text_version
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property ClearableOption<string> $deleted_at
 * @property ClearableOption<string> $deleter_id
 * @property-read Book $book
 * @property-read BookChapter $chapter
 * @property-read Collection<int, BookPageReading> $readings
 * @property-read int|null $readings_count
 * @property-read Collection<int, BookPageRevision> $revisions
 * @property-read int|null $revisions_count
 *
 * @method static \App\Engine\Domains\ModelQuery<static> beingWritten()
 * @method static \App\Engine\Domains\ModelQuery<static> containingWords(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> deletedAlone()
 * @method static \App\Engine\Domains\ModelQuery<static> deletedWithChapter()
 * @method static \App\Engine\Domains\ModelQuery<static> finished()
 * @method static \App\Engine\Domains\ModelQuery<static> forBook(Book $book)
 * @method static \App\Engine\Domains\ModelQuery<static> holdingTerms(list<string> $attributes, \App\Engine\Search\Dto\SearchTerms $terms)
 * @method static \App\Engine\Domains\ModelQuery<static> holdingWordsIn(list<string> $attributes, string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> inOrder()
 * @method static \App\Engine\Domains\ModelQuery<static> lastFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> lastReadFirst(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> namedFirst(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> onlyDeleted()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> started()
 * @method static \App\Engine\Domains\ModelQuery<static> withBodyStart()
 * @method static \App\Engine\Domains\ModelQuery<static> withDeleted()
 * @method static \App\Engine\Domains\ModelQuery<static> withReadingsOf(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> withoutText()
 * @method static \App\Engine\Domains\ModelQuery<static> written()
 *
 * @mixin \Eloquent
 */
#[Table('book_pages')]
#[Searchable('title', 'body')]
#[TextColumns('title', 'body')]
#[TakesComments(isOnText: true)]
#[ListedWithin(Book::class, 'book_id')]
#[FoundAs(Icon::Page, 'books.search.page')]
#[ReloadSignal(BookPageEvent::class, BookPagesEvent::class)]
final class BookPage extends RootModel implements AddressedRecord, ReadableRecord, SearchableRecord, WrittenText
{
    use BookPageRelationApi;
    use CanBePutBack;

    /**
     * @use KeepsRevisions<BookPageRevision>
     */
    use KeepsRevisions;

    use MatchesWords;
    use StandsInOrder;

    protected const string WORDS_COLUMN = 'title';

    /**
     * How many characters of the body its start holds, enough for its first paragraph.
     */
    private const int BODY_START = 1_000;

    /**
     * The values a new row starts with.
     *
     * @var array<string, mixed>
     */
    protected $attributes = ['text_version' => 1];

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'body' => ClearableOption::class,
            'status' => BookPageStatus::class,
            'deleted_at' => ClearableOption::class,
            'deleter_id' => ClearableOption::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A new page in the chapter, right after the other page or before all others when there is none. It gets its first
     * revision with its first text.
     *
     * @param  BookChapter  $chapter
     * @param  Actor  $actor
     * @param  Option<BookPage>  $previous
     * @param  CreateBookPageData  $data
     * @return self
     */
    public static function create(BookChapter $chapter, Actor $actor, Option $previous, CreateBookPageData $data): self
    {
        $page = new self();

        $page->setBook($chapter->root);
        $page->insertIn($chapter, $previous);

        $page->fillFromData($data, $data->columnValue(...));

        $page->save();

        if ($page->body->isDefined()) {
            $page->createRevision($actor);
        }

        $page->raise(new BookPageCreated($page->book_id, $page->id));

        return $page;
    }

    // ----------[ Mutations ]----------

    /**
     * Changes the page by the given values and raises its update event; refused when somebody changed the text since the
     * version the changes were written on.
     */
    public function updateWith(Actor $actor, UpdateBookPageData $data, bool $isNewRevision = false): void
    {
        $this->assertNewestText($data->textVersion);

        $status = $data->statusAfter($this->status);

        $this->fillFromData($data);

        $this->status = $status;

        $this->saveText($actor, $isNewRevision);

        $this->raise(new BookPageUpdated($this->book_id, $this->id));
    }

    /**
     * Gives the page the text of the revision again, as a revision of its own, so the text it had stays in the history.
     */
    public function restore(Actor $actor, BookPageRevision $revision): void
    {
        $this->setTextOf($revision);

        $this->status = BookPageStatus::ofBody($this->body);

        $this->saveText($actor, isNewRevision: true);

        $this->raise(new BookPageRestored($this->book_id, $this->id));
    }

    /**
     * Puts the page in the chapter, right after the other page or before all others when there is none. Called only by
     * its book.
     *
     * @param  BookChapter  $chapter
     * @param  Option<self>  $previous
     */
    public function moveIn(BookChapter $chapter, Option $previous = new None()): void
    {
        $this->insertIn($chapter, $previous);

        $this->save();

        $this->raise(new BookPageMoved($this->book_id, $this->id));
    }

    /**
     * Keeps the text the actor read, so only what comes later is new to them.
     */
    public function markReadBy(Actor $actor): void
    {
        foreach ($this->firstReadingsBy($actor) as $reading) {
            $reading->keepTextOf($this);

            return;
        }

        $this->createReading($actor);
    }

    /**
     * Takes the page out of its book, from where it can be put back.
     */
    public function removeBy(Actor $actor): void
    {
        $this->markDeleted($actor);

        $this->raise(new BookPageDeleted($this->book_id, $this->id));
    }

    /**
     * Puts the deleted page back in its chapter. Called only by its book.
     */
    public function putBack(): void
    {
        $this->makeRoomAmong($this->chapter->pages()->getQuery());

        $this->clearDeletion();

        $this->raise(new BookPagePutBack($this->book_id, $this->id));
    }

    /**
     * Deletes the files of every page of the book, whose rows go with the row of the book, and gives the ids of the pages.
     *
     * @param  Book  $book
     * @return list<string>
     */
    public static function deleteFilesIn(Book $book): array
    {
        $pageIds = [];

        foreach ($book->pagesWithDeleted()->inPartsById() as $page) {
            self::deleteFilesOf($page);

            $pageIds[] = $page->id;
        }

        return $pageIds;
    }

    /**
     * Deletes the page for good, with its files.
     */
    #[Override]
    public function delete(): bool
    {
        $deleted = (bool) parent::delete();

        $this->raise(new BookPageDeleted($this->book_id, $this->id));

        return $deleted;
    }

    // ----------[ Relations ]----------

    /**
     * The book the page is of.
     *
     * @return BelongsTo<Book, $this>
     */
    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    /**
     * The chapter the page stands in, also when that is deleted.
     *
     * @return BelongsTo<BookChapter, $this>
     */
    public function chapter(): BelongsTo
    {
        return $this->belongsTo(BookChapter::class)->withDeleted();
    }

    /**
     * The page's saved texts.
     *
     * @return HasMany<BookPageRevision, $this>
     */
    public function revisions(): HasMany
    {
        return $this->hasMany(BookPageRevision::class, 'page_id');
    }

    /**
     * What each reader of the page saw of it last.
     *
     * @return HasMany<BookPageReading, $this>
     */
    public function readings(): HasMany
    {
        return $this->hasMany(BookPageReading::class, 'page_id');
    }

    /**
     * What the actor saw of the page last.
     *
     * @param  Actor  $actor
     * @return HasMany<BookPageReading, $this>
     */
    public function readingsBy(Actor $actor): HasMany
    {
        return $this->readings()->forActor($actor);
    }

    // ----------[ Predicates ]----------

    /**
     * Whether this is a written page and no other page of its book is.
     */
    public function isFirstWrittenOfBook(): bool
    {
        return $this->status->is(BookPageStatus::Written)
            && ! $this->book->writtenPages()->whereKeyNot($this->id)->exists();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isDraft(): bool
    {
        return false;
    }

    // ----------[ Getters ]----------

    /**
     * The mark its status gives it in a list; none for a status that has none.
     *
     * @return Option<ReadingMark>
     */
    public function statusMark(): Option
    {
        return $this->status->mark();
    }

    /**
     * Who writes the book of the page.
     */
    #[Override]
    public function ownerActorId(): Option
    {
        return $this->book->ownerActorId();
    }

    /**
     * The first sentence of the page, as plain words, when it opens with a paragraph.
     *
     * @return Option<string>
     */
    public function firstSentence(): Option
    {
        $text = ReadingText::of($this->writtenBody(), static fn (string $address): string => $address);

        return $text->summary->map(self::firstSentenceIn(...));
    }

    /**
     * The page with the text it had in the revision, without saving it; refused when it has no such revision.
     */
    public function withTextOfRevision(int $number): self
    {
        $missing = BookRefused::revisionMissing($this->title, $number);
        $page = clone $this;

        $page->setTextOf($this->findRevision($number)->getOrThrow($missing));

        return $page;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function searchHit(): SearchHit
    {
        return new SearchHit(RecordReference::of($this), $this->title, $this->address())->withLine($this->book->title);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function address(): string
    {
        return route('books.pages.show', [$this->book_id, $this->id]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function openLabel(): string
    {
        return __('books.addressed_record.open_page_label');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): BookPageResource
    {
        return BookPageResource::from($this);
    }

    /**
     * The page with its text and the headings in it.
     */
    #[Override]
    public function toRecordReader(): RecordReaderData
    {
        return BookPageReaderData::from($this);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a place after a page that stands in another chapter.
     */
    private static function assertStandsIn(BookChapter $chapter, self $previous): void
    {
        if ($previous->chapter_id !== $chapter->id) {
            throw BookRefused::previousElsewhere($previous->title);
        }
    }

    // ----------[ Internals ]----------

    /**
     * The first sentence of the HTML, as plain words.
     */
    private static function firstSentenceIn(string $html): string
    {
        $words = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5);

        $end = mb_strpos($words, '. ');

        if ($end === false) {
            return $words;
        }

        return mb_substr($words, 0, $end + 1);
    }

    /**
     * Stands in the chapter right after the other page, or before all others when there is none.
     *
     * @param  BookChapter  $chapter
     * @param  Option<self>  $previous
     */
    private function insertIn(BookChapter $chapter, Option $previous = new None()): void
    {
        $previous->forAll(self::assertStandsIn($chapter, ?));

        $this->setChapter($chapter);

        $this->insertAmong($chapter->pages()->getQuery(), $previous);
    }

    // ----------[ Scopes ]----------

    /**
     * Keeps the pages that are written.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function finished(Builder $query): void
    {
        $query->where('status', BookPageStatus::Written);
    }

    /**
     * Keeps the pages somebody is writing.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function beingWritten(Builder $query): void
    {
        $query->where('status', BookPageStatus::Writing);
    }

    /**
     * Keeps only the pages that were deleted with their chapter, and not before it.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function deletedWithChapter(Builder $query): void
    {
        $query->withoutGlobalScope(self::KEPT)->whereHas('chapter', static function (Builder $chapter): void {
            $chapter->whereColumn('book_chapters.deleted_at', '<=', 'book_pages.deleted_at');
        });
    }

    /**
     * Keeps the deleted pages whose chapter still stands, without their texts.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function deletedAlone(Builder $query): void
    {
        $query
            ->onlyDeleted()
            ->select(['id', 'book_id', 'chapter_id', 'title', 'deleted_at', 'deleter_id'])
            ->whereHas('chapter', static fn (Builder $chapter): Builder => $chapter->whereNull('deleted_at'))
            ->with('chapter');
    }

    /**
     * Keeps the pages of the book.
     *
     * @param  Builder<self>  $query
     * @param  Book  $book
     */
    #[Scope]
    protected function forBook(Builder $query, Book $book): void
    {
        $query->where('book_id', $book->id);
    }

    /**
     * Leaves out the pages that are still to come.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function started(Builder $query): void
    {
        $query->whereNot('status', BookPageStatus::Planned);
    }

    /**
     * Loads what the actor saw of each page last, and nothing of other readers.
     *
     * @param  Builder<self>  $query
     * @param  Actor  $actor
     */
    #[Scope]
    protected function withReadingsOf(Builder $query, Actor $actor): void
    {
        $query->with(['readings' => static fn (HasMany $readings): HasMany => $readings->forActor($actor)]);
    }

    /**
     * Keeps the pages the actor read, the last read first.
     *
     * @param  Builder<self>  $query
     * @param  Actor  $actor
     */
    #[Scope]
    protected function lastReadFirst(Builder $query, Actor $actor): void
    {
        $query
            ->join('book_page_readings', 'book_page_readings.page_id', '=', 'book_pages.id')
            ->where('book_page_readings.actor_id', $actor->actorId())
            ->orderByDesc('book_page_readings.updated_at')
            ->select('book_pages.*');
    }

    /**
     * Gives the pages with only the start of their text, for a list of them.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withBodyStart(Builder $query): void
    {
        $query
            ->select(['id', 'book_id', 'chapter_id', 'position', 'title', 'status', 'text_version', 'updated_at'])
            ->selectRaw('left(body, ?) as body', [self::BODY_START]);
    }
}
