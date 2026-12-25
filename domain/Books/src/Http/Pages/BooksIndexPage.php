<?php

declare(strict_types=1);

namespace Domain\Books\Http\Pages;

use App\Engine\Domains\Contracts\ListSource;
use App\Engine\Domains\ListQuery;
use App\Engine\Help\HelpLibrary;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Enums\Icon;
use App\Http\Data\ListLandingData;
use App\Http\Data\PageActionData;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageNoticeData;
use App\Http\Filters\ListFilterGroup;
use App\Http\Layouts\ListPageLayout;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Books\Data\BookListItemData;
use Domain\Books\Data\BookTypeData;
use Domain\Books\Data\HelpBookData;
use Domain\Books\Enums\BookType;
use Domain\Books\Http\Requests\BookIndexRequest;
use Domain\Books\Http\Support\BookFactsReader;
use Domain\Books\Models\Book;
use Domain\Projects\Contracts\ProjectFinder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The books, the last changed first, each with how many of its pages are written and who works on it, and the help of
 * the journal below them.
 *
 * @extends ListPageLayout<Book>
 */
#[TypeScript]
#[PageRequest(BookIndexRequest::class)]
#[Route('/books', 'books.index', ['auth'])]
final class BooksIndexPage extends ListPageLayout
{
    /**
     * The value of the address that holds the chosen project.
     */
    private const string PROJECT = 'project';

    /**
     * The value of the filter that leaves nothing out.
     */
    private const string ALL = 'all';

    #[Hidden, FromContainer(BookFactsReader::class)]
    public BookFactsReader $facts;

    #[Hidden, FromContainer(ProjectFinder::class)]
    public ProjectFinder $projects;

    #[Hidden, FromContainer(HelpLibrary::class)]
    public HelpLibrary $help;

    /**
     * What a first book can start from.
     *
     * @var ClosureLazy|list<BookTypeData>
     */
    #[Computed]
    #[DataCollectionOf(BookTypeData::class)]
    public ClosureLazy|array $types {
        get => Lazy::closure(BookTypeData::ofAll(...));
    }

    #[Computed]
    public ClosureLazy|HelpBookData $helpBook {
        get => Lazy::closure($this->helpBook(...));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function component(): string
    {
        return 'books/Index';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return __('books.domain.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function query(): ListSource
    {
        return new ListQuery(Book::reachableQuery()->withPageFacts()->lastChangedFirst());
    }

    /**
     * The books of everybody stand in one list, as several work on one book.
     */
    #[Override]
    protected function isGroupedByOwner(): bool
    {
        return false;
    }

    /**
     * {@inheritDoc}
     *
     * @param  list<Book>  $records
     * @return list<BookListItemData>
     */
    #[Override]
    protected function itemsOf(array $records): array
    {
        $facts = $this->facts->factsOf(new Collection($records)->toBase());

        return array_values(BookListItemData::collect($facts));
    }

    /**
     * The project the books are about.
     */
    #[Override]
    protected function filterGroups(): array
    {
        $choices = [
            self::ALL => __('books.filters.list.label.all'),
            ...array_column($this->projects->choices(), 'label', 'value'),
        ];

        $title = __('books.frontend.index.column.project');

        return [new ListFilterGroup(self::PROJECT, $title, $choices, self::filterByProject(...))];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::from([
            'icon' => Icon::Books,
            'title' => __('books.frontend.index.none'),
        ]);
    }

    /**
     * No landing page: the list takes the whole width, as a book opens on a screen of its own.
     *
     * @return Option<ListLandingData>
     */
    #[Override]
    protected function landing(): Option
    {
        return new None();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function actions(): PageActionSetData
    {
        $href = route('books.new', BookType::FunctionalDesign->value);

        return PageActionSetData::withPrimary(PageActionData::visit(__('books.frontend.new.title'), $href));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function listHref(): string
    {
        return route('books.index');
    }

    /**
     * Keeps the books about the chosen project.
     *
     * @param  Builder<covariant Model>  $query
     * @param  string  $project
     */
    private static function filterByProject(Builder $query, string $project): void
    {
        if ($project !== self::ALL) {
            $query->scopes(['forProject' => [$project]]);
        }
    }

    /**
     * The help with how many pages it has.
     */
    private function helpBook(): HelpBookData
    {
        $pageCount = count($this->help->pages());

        return HelpBookData::from([
            'title' => __('core.http.help.title'),
            'href' => route('help'),
            'pageCount' => $pageCount,
        ]);
    }
}
