<?php

declare(strict_types=1);

namespace Domain\Books\Http\Pages;

use App\Http\Actions\ReaderActionAddress;
use App\Http\AppContext\BreadcrumbData;
use App\Http\Pages\PageObject;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use App\Http\Screens\Contracts\Screen;
use App\Http\Support\ReceiverChoiceReader;
use Domain\Books\Commands\CreateBook\CreateBookCommand;
use Domain\Books\Data\BookTypeData;
use Domain\Books\Data\NewBookData;
use Domain\Books\Http\Requests\BookNewRequest;
use Domain\Projects\Contracts\ProjectFinder;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The page a book is made on, which starts with the chapters of the type in its address.
 */
#[TypeScript]
#[PageRequest(BookNewRequest::class)]
#[Route('/books/new/{type}', 'books.new', ['auth'])]
final class BookNewPage extends PageObject implements Screen
{
    #[Hidden, FromContainer(BookNewRequest::class)]
    public BookNewRequest $request;

    #[Hidden, FromContainer(ProjectFinder::class)]
    public ProjectFinder $projects;

    #[Hidden, FromContainer(ReceiverChoiceReader::class)]
    public ReceiverChoiceReader $writers;

    /**
     * The name of the page in the tab of the browser.
     */
    #[Computed]
    public ClosureLazy|string $title {
        get => Lazy::closure(fn (): string => $this->title());
    }

    #[Computed]
    public ClosureLazy|NewBookData $newBook {
        get => Lazy::closure($this->newBook(...));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function component(): string
    {
        return 'books/New';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return __('books.frontend.new.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function stepsAbove(): array
    {
        return [BreadcrumbData::to(__('books.domain.title'), route('books.index'))];
    }

    /**
     * The page has a header of its own, which holds the path.
     */
    #[Override]
    protected function showsTopBar(): bool
    {
        return false;
    }

    /**
     * What can be chosen for the book, with the type of the address.
     */
    private function newBook(): NewBookData
    {
        return NewBookData::from([
            'type' => $this->request->type(),
            'types' => BookTypeData::ofAll(),
            'projects' => $this->projects->choices(),
            'writers' => $this->writers->receivers(),
            'createHref' => ReaderActionAddress::withoutRecord(CreateBookCommand::class),
        ]);
    }
}
