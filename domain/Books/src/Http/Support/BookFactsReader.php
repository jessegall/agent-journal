<?php

declare(strict_types=1);

namespace Domain\Books\Http\Support;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Drivers\Contracts\DriverRegistry;
use App\Engine\Drivers\Data\DriverMarkData;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Http\Menus\RecordMenu;
use Domain\Books\Data\BookFactsData;
use Domain\Books\Data\BookWriterData;
use Domain\Books\Models\Book;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\Dto\ProjectName;
use Domain\Projects\ProjectFilters;
use Domain\Projects\ProjectNames;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Reads what a list and the cover say of books beside their texts, those of many books in one read of each kind.
 */
final readonly class BookFactsReader
{
    public function __construct(
        private ProjectsApi $projects,
        private AgentsApi $agents,
        private ActorNameReader $names,
        private DriverRegistry $drivers,
    ) {}

    /**
     * The facts of each book, in the same order. The books come with the facts of their pages.
     *
     * @param  Collection<int, Book>  $books
     * @return list<BookFactsData>
     */
    public function factsOf(Collection $books): array
    {
        $projects = $this->projectNamesOf($books);
        $writers = $this->writersOf($books);

        return $books
            ->map(static fn (Book $book): BookFactsData => self::factsFrom($book, $projects, $writers[$book->id]))
            ->values()
            ->all();
    }

    /**
     * The facts of the book, which comes with those of its pages.
     *
     * @param  Book  $book
     * @param  array<string, string>  $projects  the name of each project by its id
     * @param  BookWriterData  $writer
     * @return BookFactsData
     */
    private static function factsFrom(Book $book, array $projects, BookWriterData $writer): BookFactsData
    {
        $project = $book->project_id->flatMap(Option::fromArraysValue($projects, ?));
        $changedAt = Carbon::parse($book->getAttribute('pages_max_updated_at') ?? $book->updated_at);

        return BookFactsData::builder()
            ->id($book->id)
            ->href(self::startOf($book))
            ->title($book->title)
            ->summary($book->summary)
            ->pageCount($book->pages_count)
            ->writtenCount($book->written_pages_count)
            ->project($project)
            ->writer($writer)
            ->menu(RecordMenu::referenceTo(RecordReference::of($book)))
            ->changedAt($changedAt)
            ->build();
    }

    /**
     * Where the book opens: its cover, or its page when it has only one.
     */
    private static function startOf(Book $book): string
    {
        if ($book->pages_count !== 1) {
            return $book->address();
        }

        return route('books.pages.show', [$book->id, $book->getAttribute('pages_max_id')]);
    }

    /**
     * The name of the project the book is about.
     *
     * @param  Book  $book
     * @return Option<string>
     */
    public function projectNameOf(Book $book): Option
    {
        return $book->project_id->flatMap(Option::fromArraysValue($this->projectNamesOf(new Collection([$book])), ?));
    }

    /**
     * The facts of one book, read with those of its pages.
     */
    public function factsOfOne(Book $book): BookFactsData
    {
        $withFacts = Book::query()->withPageFacts()->findOrFail($book->id);

        return $this->factsOf(new Collection([$withFacts]))[0];
    }

    /**
     * The name of each project the books are about, by its id.
     *
     * @param  Collection<int, Book>  $books
     * @return array<string, string>
     */
    private function projectNamesOf(Collection $books): array
    {
        $ids = $books->flatMap(static fn (Book $book): array => [...$book->project_id])->unique()->values()->all();

        return $this->projects->findMany(ProjectFilters::all()->only($ids), new ProjectNames())
            ->map(static fn (ProjectName $project): string => $project->name)
            ->all();
    }

    /**
     * Who writes each book, by the id of the book.
     *
     * @param  Collection<int, Book>  $books
     * @return array<string, BookWriterData>
     */
    private function writersOf(Collection $books): array
    {
        $actorIds = $books->pluck('actor_id')->unique()->values()->all();
        $names = $this->names->namesOf($actorIds);
        $marks = $this->marksOf($actorIds);
        $writers = [];

        foreach ($books as $book) {
            $writers[$book->id] = BookWriterData::from([
                'name' => $names[$book->actor_id] ?? __('books.writer.gone'),
                'mark' => Option::fromArraysValue($marks, $book->actor_id),
                'isWriting' => $book->pages_in_writing_count > 0,
            ]);
        }

        return $writers;
    }

    /**
     * The mark of each agent among the actors, by the id of the actor.
     *
     * @param  list<string>  $actorIds
     * @return array<string, DriverMarkData>
     */
    private function marksOf(array $actorIds): array
    {
        $marks = [];

        foreach ($this->agents->findMany(AgentFilters::forActors($actorIds)) as $agent) {
            $marks[$agent->actorId] = $this->drivers->markOf($agent->driver);
        }

        return $marks;
    }
}
