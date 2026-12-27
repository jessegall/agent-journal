<?php

declare(strict_types=1);

namespace Domain\Books\Commands\CreateBook;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Options\Option;
use App\Engine\Records\Commands\TransferRecord\TransferRecordCommand;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\CurrentRun;
use Domain\Books\Data\CreateBookData;
use Domain\Books\Jobs\DockNewBook;
use Domain\Books\Jobs\MarkNewBook;
use Domain\Books\Models\Book;
use Domain\Books\Support\BookProjectFinder;
use Domain\Books\Support\WriterAgentStarter;
use Domain\Projects\Contracts\ProjectContract;
use Generator;

#[Handles(CreateBookCommand::class)]
final readonly class CreateBookHandler extends CommandHandler
{
    public function __construct(
        private BookProjectFinder $projects,
        private WriterAgentStarter $agents,
        private CurrentRun $run,
        private CommandBus $commands,
    ) {}

    /**
     * Creates the book and hands it to who writes it; an agent is started on it. A book made in a chat is docked and
     * marked there.
     *
     * @param  Actor  $actor
     * @param  CreateBookData  $data
     * @return Generator<int, Job, mixed, Book>
     */
    public function handle(Actor $actor, CreateBookData $data): Generator
    {
        $agentId = $data->writer->reject($actor->actorId())->filter($this->agents->isAgent(...));

        $project = $agentId
            ->map($this->projects->ofWork(...))
            ->getOrCall(fn (): Option => $this->projectOfUser($actor, $data));

        $book = Book::create($actor, $project, $data);

        foreach ($data->writer->reject($actor->actorId()) as $writerId) {
            $this->commands->dispatch(new TransferRecordCommand(RecordReference::of($book)->toText(), $writerId));
        }

        foreach ($agentId as $writerId) {
            $this->agents->start($writerId, $actor, $book->prompt());
        }

        yield new DockNewBook($book->id);
        yield new MarkNewBook($book->id, $this->run->origin());

        return $book;
    }

    /**
     * The project a user or the maker itself writes the book about: the named one, or the one the maker works in.
     *
     * @param  Actor  $maker
     * @param  CreateBookData  $data
     * @return Option<ProjectContract>
     */
    private function projectOfUser(Actor $maker, CreateBookData $data): Option
    {
        return $data->project
            ->map($this->projects->named(...))
            ->orElse($this->projects->ofWork($maker->actorId()));
    }
}
