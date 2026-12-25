<?php

declare(strict_types=1);

namespace Domain\Books\Http\Pages;

use App\Http\Attributes\DataResolver;
use App\Http\Pages\PageObject;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use App\Http\Screens\Contracts\Screen;
use Domain\Books\Data\BookFactsData;
use Domain\Books\Events\BookEvent;
use Domain\Books\Events\BookPageEvent;
use Domain\Books\Http\Requests\BookIndexRequest;
use Domain\Books\Http\Resolvers\BookFactsResolver;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The books, each with how many of its pages are written and who works on it.
 */
#[TypeScript]
#[Route('/books', 'books.index', ['auth'])]
#[PageRequest(BookIndexRequest::class)]
final class BooksIndexPage extends PageObject implements Screen
{
    /**
     * The least time between two reloads of the list: an agent that writes changes it page by page.
     */
    private const int RELOAD_PAUSE_MILLISECONDS = 5_000;

    /**
     * @var list<BookFactsData>
     */
    #[DataCollectionOf(BookFactsData::class)]
    #[DataResolver(BookFactsResolver::class, reloadSignals: [
        BookEvent::class,
        BookPageEvent::class,
    ], reloadPauseMilliseconds: self::RELOAD_PAUSE_MILLISECONDS)]
    public LiveProp|array $books;

    #[Computed]
    public ClosureLazy|string $title {
        get => Lazy::closure(fn (): string => $this->title());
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
}
