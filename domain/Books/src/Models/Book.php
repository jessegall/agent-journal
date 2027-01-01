<?php

declare(strict_types=1);

namespace Domain\Books\Models;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Attributes\SequenceNumber;
use App\Engine\Domains\Concerns\MatchesNumber;
use App\Engine\Domains\Concerns\MatchesWords;
use App\Engine\Domains\Contracts\AddressedRecord;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\Attributes\ListedByOwner;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Engine\Records\Concerns\TransfersToActor;
use App\Engine\Records\Contracts\TransferableRecord;
use App\Engine\Records\RecordReference;
use App\Engine\Search\Attributes\FoundAs;
use App\Engine\Search\Attributes\Searchable;
use App\Engine\Search\Attributes\WrittenBy;
use App\Engine\Search\Contracts\SearchableRecord;
use App\Engine\Search\SearchHit;
use App\Enums\Icon;
use App\Http\Data\RecordActionsData;
use App\Http\Pages\Contracts\ActionableRecord;
use Domain\Books\Data\BookActionsData;
use Domain\Books\Data\BookChapterData;
use Domain\Books\Data\CreateBookData;
use Domain\Books\Data\CreateBookPageData;
use Domain\Books\Data\UpdateBookData;
use Domain\Books\Enums\BookType;
use Domain\Books\Events\BookCreated;
use Domain\Books\Events\BookDeleted;
use Domain\Books\Events\BookEvent;
use Domain\Books\Events\BookMoved;
use Domain\Books\Events\BookPageEvent;
use Domain\Books\Events\BookPagesDeleted;
use Domain\Books\Events\BookPagesEvent;
use Domain\Books\Events\BookUpdated;
use Domain\Books\Exceptions\BookRefused;
use Domain\Books\Models\Concerns\Api\BookRelationApi;
use Domain\Books\Resources\BookResource;
use Domain\Core\Inboxes\Attributes\Mentionable;
use Domain\Core\Inboxes\Enums\ColumnMatch;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Projects\Models\Project;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support;
use Illuminate\Support\Carbon;
use Override;

/**
 * Pages in chapters, which a user and an agent write together and read as one whole. It belongs to who writes it, and is
 * the root of the Books domain.
 *
 * @property string $id
 * @property string $actor_id
 * @property int $number
 * @property string $title
 * @property ClearableOption<string> $summary
 * @property BookType $type
 * @property ClearableOption<string> $project_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, BookChapter> $chapters
 * @property-read int|null $chapters_count
 * @property-read Collection<int, BookChapter> $chaptersFromLast
 * @property-read int|null $chapters_from_last_count
 * @property-read Collection<int, BookChapter> $chaptersInOrder
 * @property-read int|null $chapters_in_order_count
 * @property-read Collection<int, BookChapter> $chaptersWithDeleted
 * @property-read int|null $chapters_with_deleted_count
 * @property-read Collection<int, BookPage> $pages
 * @property-read int|null $pages_count
 * @property-read Collection<int, BookPage> $pagesInWriting
 * @property-read int|null $pages_in_writing_count
 * @property-read Collection<int, BookPage> $pagesWithDeleted
 * @property-read int|null $pages_with_deleted_count
 * @property-read Project|null $project
 * @property-read Collection<int, BookPage> $writtenPages
 * @property-read int|null $written_pages_count
 *
 * @method static \App\Engine\Domains\ModelQuery<static> containingWords(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> forProject(string $projectId)
 * @method static \App\Engine\Domains\ModelQuery<static> holdingTerms(list<string> $attributes, \App\Engine\Search\Dto\SearchTerms $terms)
 * @method static \App\Engine\Domains\ModelQuery<static> holdingWordsIn(list<string> $attributes, string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> lastChangedFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> namedFirst(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestNumberFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> withNumber(int $number)
 * @method static \App\Engine\Domains\ModelQuery<static> withPageCounts()
 * @method static \App\Engine\Domains\ModelQuery<static> withPageFacts()
 *
 * @mixin \Eloquent
 */
#[ListedByOwner]
#[Table('books')]
#[SequenceNumber('number')]
#[Searchable('title', 'summary')]
#[FoundAs(Icon::Books, 'books.search.book')]
#[ReloadSignal(BookEvent::class, BookPageEvent::class, BookPagesEvent::class)]
#[Mentionable(['book'], [
    'number' => ColumnMatch::Number,
    'title' => ColumnMatch::CloseText,
])]
#[WrittenBy]
final class Book extends RootModel implements ActionableRecord, AddressedRecord, SearchableRecord, TransferableRecord
{
    use BookRelationApi {
        assignProject as private __assignProject;
    }
    use MatchesNumber;
    use MatchesWords;
    use TransfersToActor;

    protected const string WORDS_COLUMN = 'title';

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'summary' => ClearableOption::class,
            'project_id' => ClearableOption::class,
            'type' => BookType::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A new book with the next book number and its first chapters. One that starts empty has one page to write on.
     *
     * @param  Actor  $actor  who writes it
     * @param  Option<ProjectContract>  $project
     * @param  CreateBookData  $data
     * @return self
     */
    public static function create(Actor $actor, Option $project, CreateBookData $data): self
    {
        $book = new self();

        $book->setActor($actor);
        $book->setProject($project);

        $book->fillFromData($data);

        $book->save();

        $book->raise(new BookCreated($book->id, $book->number));
        $book->addFirstChapters($actor, $data);

        return $book;
    }

    // ----------[ Mutations ]----------

    /**
     * Changes the book by the given values and raises its update event.
     */
    public function updateWith(UpdateBookData $data): void
    {
        $this->fillFromData($data);

        $this->save();

        $this->raise(new BookUpdated($this->id, $this->number));
    }

    /**
     * Has the book be about the project from now on.
     */
    public function assignProject(ProjectContract $project): void
    {
        $this->__assignProject($project);

        $this->raise(new BookMoved($this->id, $this->number));
    }

    /**
     * Adds a chapter right after the other one, or at the end when there is none.
     *
     * @param  BookChapterData  $data
     * @param  Option<BookChapter>  $previous
     * @return BookChapter
     */
    public function addChapter(BookChapterData $data, Option $previous = new None()): BookChapter
    {
        return $this->createChapter($previous->orElse($this->firstChaptersFromLast()), $data);
    }

    /**
     * Puts the page in the chapter, right after the other page or before all others when there is none.
     *
     * @param  BookPage  $page
     * @param  Option<BookChapter>  $chapter  none for the chapter of the other page, or else for the one it stands in
     * @param  Option<BookPage>  $previous
     */
    public function movePage(BookPage $page, Option $chapter = new None(), Option $previous = new None()): void
    {
        $this->assertHolds($page);

        $previous->forAll($this->assertHolds(...));

        $chapterId = $chapter->map(static fn (BookChapter $chosen): string => $chosen->id)
            ->orElse($previous->map(static fn (BookPage $other): string => $other->chapter_id))
            ->getOrElse($page->chapter_id);

        $page->moveIn($this->getChapter($chapterId), $previous);
    }

    /**
     * Deletes the book for good with every page it ever had, so the files of each go too.
     */
    #[Override]
    public function delete(): bool
    {
        $pageIds = BookPage::deleteFilesIn($this);
        $deleted = (bool) parent::delete();

        if ($pageIds !== []) {
            $this->raise(new BookPagesDeleted($this->id, $pageIds));
        }

        $this->raise(new BookDeleted($this->id, $this->number));

        return $deleted;
    }

    // ----------[ Relations ]----------

    /**
     * The project the book is about, if any.
     *
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * The chapters of the book.
     *
     * @return HasMany<BookChapter, $this>
     */
    public function chapters(): HasMany
    {
        return $this->hasMany(BookChapter::class)->chaperone('root');
    }

    /**
     * The chapters of the book in their order.
     *
     * @return HasMany<BookChapter, $this>
     */
    public function chaptersInOrder(): HasMany
    {
        return $this->chapters()->inOrder();
    }

    /**
     * The chapters of the book, those that are deleted too.
     *
     * @return HasMany<BookChapter, $this>
     */
    public function chaptersWithDeleted(): HasMany
    {
        return $this->chapters()->withDeleted();
    }

    /**
     * The pages of the book, those that are deleted too.
     *
     * @return HasMany<BookPage, $this>
     */
    public function pagesWithDeleted(): HasMany
    {
        return $this->pages()->withDeleted();
    }

    /**
     * The chapters of the book, the last first.
     *
     * @return HasMany<BookChapter, $this>
     */
    public function chaptersFromLast(): HasMany
    {
        return $this->chapters()->lastFirst();
    }

    /**
     * The pages of the book that are written.
     *
     * @return HasMany<BookPage, $this>
     */
    public function writtenPages(): HasMany
    {
        return $this->pages()->finished();
    }

    /**
     * The pages of the book somebody is writing.
     *
     * @return HasMany<BookPage, $this>
     */
    public function pagesInWriting(): HasMany
    {
        return $this->pages()->beingWritten();
    }

    /**
     * The pages of the book, in no order.
     *
     * @return HasMany<BookPage, $this>
     */
    public function pages(): HasMany
    {
        return $this->hasMany(BookPage::class);
    }

    // ----------[ Getters ]----------

    /**
     * What its type of book is called; none for a type without a name.
     *
     * @return Option<string>
     */
    public function typeLabel(): Option
    {
        return $this->type->label();
    }

    /**
     * The chapters of the book in their order, each with its pages and only the start of their texts, read in parts.
     *
     * @return Collection<int, BookChapter>
     */
    public function contents(): Collection
    {
        return $this->chaptersWith($this->pages()->inOrder()->withBodyStart()->inParts()->collect());
    }

    /**
     * The chapters of the book in their order, each with those of the pages that stand in it.
     *
     * @param  Support\Collection<int, BookPage>  $pages
     * @return Collection<int, BookChapter>
     */
    private function chaptersWith(Support\Collection $pages): Collection
    {
        $chapters = new Collection($this->chaptersInOrder()->inParts());
        $byChapter = $pages->groupBy('chapter_id');

        foreach ($chapters as $chapter) {
            $ofChapter = new Collection($byChapter->get($chapter->id, []));

            $chapter->setRelation('pagesInOrder', $ofChapter->each->setRelation('chapter', $chapter));
        }

        return $chapters;
    }

    /**
     * Puts the deleted page back where it stood, with its chapter when that is deleted too.
     */
    public function putBackPage(string $pageId): BookPage
    {
        $page = $this->pageWithDeleted($pageId)->getOrThrow(BookRefused::entryGone());

        if ($page->chapter->deleted_at->isDefined()) {
            $page->chapter->putBack();
        }

        $page->putBack();

        return $page;
    }

    /**
     * Puts the deleted chapter back where it stood, with the pages that were deleted with it.
     */
    public function putBackChapter(string $chapterId): BookChapter
    {
        $chapter = $this->chapterWithDeleted($chapterId)->getOrThrow(BookRefused::entryGone());

        foreach ($chapter->pagesDeletedWithIt()->inPartsById() as $page) {
            $page->putBack();
        }

        $chapter->putBack();

        return $chapter;
    }

    /**
     * The page of the book with the id, also when it is deleted; none when the book never had it.
     *
     * @param  string  $pageId
     * @return Option<BookPage>
     */
    public function pageWithDeleted(string $pageId): Option
    {
        $pages = $this->getPagesWithDeleted([$pageId]);

        return Option::fromValue($pages->first());
    }

    /**
     * Every page with its whole text, in the order they are read.
     *
     * @return Support\Collection<int, BookPage>
     */
    public function pagesInReadingOrder(): Support\Collection
    {
        return $this->chaptersWith($this->pages()->inOrder()->inParts()->collect())
            ->toBase()
            ->flatMap(static fn (BookChapter $chapter): Collection => $chapter->pagesInOrder)
            ->values();
    }

    /**
     * What an agent that writes the book is given: its title, what it is about and its chapters, and how to start.
     */
    public function prompt(): string
    {
        $about = $this->summary
            ->map(static fn (string $summary): string => __('books.prompts.about', ['summary' => $summary]))
            ->getOrCall(static fn (): string => __('books.prompts.about_nothing'));

        $titles = $this->allChaptersInOrder()->pluck('title')->all();
        $lines = array_map(static fn (string $title): string => "- {$title}", $titles);
        $chapters = implode("\n", $lines);

        return __('books.prompts.write', [
            'title' => $this->title,
            'book' => RecordReference::of($this)->toText(),
            'about' => $about,
            'chapters' => $chapters,
        ]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function searchHit(): SearchHit
    {
        $hit = SearchHit::of($this, 'books.show', "#{$this->number} {$this->title}");

        return $this->summary->map($hit->withLine(...))->getOrElse($hit);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function address(): string
    {
        return route('books.show', $this->id);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function openLabel(): string
    {
        return __('books.addressed_record.open_label');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function recordActions(): RecordActionsData
    {
        return BookActionsData::from($this);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): BookResource
    {
        return BookResource::from($this);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a page of another book.
     */
    private function assertHolds(BookPage $page): void
    {
        if ($page->book_id !== $this->id) {
            throw BookRefused::pageElsewhere($page->title);
        }
    }

    // ----------[ Internals ]----------

    /**
     * The chapter of the book with the id, also when it is deleted; none when the book never had it.
     *
     * @param  string  $chapterId
     * @return Option<BookChapter>
     */
    private function chapterWithDeleted(string $chapterId): Option
    {
        $chapters = $this->getChaptersWithDeleted([$chapterId]);

        return Option::fromValue($chapters->first());
    }

    /**
     * Adds the chapters the book starts with, and a page to one that starts empty.
     */
    private function addFirstChapters(Actor $actor, CreateBookData $data): void
    {
        foreach ($data->chapterTitles() as $title) {
            $chapter = $this->addChapter(BookChapterData::new($title));

            if ($data->startsEmpty()) {
                $chapter->addPage($actor, CreateBookPageData::new($this->title));
            }
        }
    }

    // ----------[ Scopes ]----------

    /**
     * Keeps the books about the project.
     *
     * @param  Builder<self>  $query
     * @param  string  $projectId
     */
    #[Scope]
    protected function forProject(Builder $query, string $projectId): void
    {
        $query->where('project_id', $projectId);
    }

    /**
     * Counts the pages of each book into pages_count, and those that are written into written_pages_count.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withPageCounts(Builder $query): void
    {
        $query->withCount(['pages', 'writtenPages']);
    }

    /**
     * Gives each book how many pages it has, are written and are being written, when one changed last, and the id of the last one.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withPageFacts(Builder $query): void
    {
        $query->withPageCounts()->withCount('pagesInWriting')->withMax('pages', 'updated_at')
            ->withMax('pages', 'id');
    }

    /**
     * Puts the book that changed last first, by itself or by one of its pages.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function lastChangedFirst(Builder $query): void
    {
        $lastPage = 'select max(book_pages.updated_at) from book_pages where book_pages.book_id = books.id';

        $query->orderByRaw("greatest(books.updated_at, ({$lastPage})) desc");
    }
}
