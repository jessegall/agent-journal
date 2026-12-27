<?php

declare(strict_types=1);

namespace Domain\Books\Http\Pages;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\Option;
use App\Http\Actions\ReaderActionAddress;
use App\Http\AppContext\BreadcrumbData;
use App\Http\Data\ReceiverGroupData;
use App\Http\Pages\PageObject;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use App\Http\Screens\Contracts\Screen;
use App\Http\Support\ReceiverChoiceReader;
use Domain\Books\Commands\CreateBook\CreateBookCommand;
use Domain\Books\Data\BookTypeData;
use Domain\Books\Data\NewBookData;
use Domain\Books\Http\Requests\BookNewRequest;
use Domain\Books\Support\BookProjectFinder;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Projects\Contracts\ProjectFinder;
use Inertia\OptionalProp;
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

    #[Hidden, FromContainer(BookProjectFinder::class)]
    public BookProjectFinder $bookProjects;

    #[Hidden, FromContainer(CurrentActor::class)]
    public CurrentActor $current;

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
     * The name of the project the chosen agent brings to the book, read once an agent is chosen.
     *
     * @var OptionalProp|Option<string>
     */
    #[Computed]
    public OptionalProp|Option $writerProject {
        get => new OptionalProp(fn (): Option => $this->writerProject());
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
            'writer' => $this->current->actor()->actorId(),
            'createHref' => ReaderActionAddress::withoutRecord(CreateBookCommand::class),
        ]);
    }

    /**
     * The name of the project of the chosen agent; none for one in no project, or that the viewer cannot choose.
     *
     * @return Option<string>
     */
    private function writerProject(): Option
    {
        return $this->request->writer()
            ->filter($this->isOffered(...))
            ->flatMap($this->bookProjects->ofWork(...))
            ->map(static fn (ProjectContract $project): string => $project->name);
    }

    /**
     * Whether the viewer can choose who has the id to write a book.
     */
    private function isOffered(string $writerId): bool
    {
        return array_any(
            $this->writers->receivers(),
            static fn (ReceiverGroupData $group): bool => in_array(
                $writerId,
                array_column($group->choices, 'value'),
                true,
            ),
        );
    }
}
