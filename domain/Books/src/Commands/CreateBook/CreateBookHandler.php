<?php

declare(strict_types=1);

namespace Domain\Books\Commands\CreateBook;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Records\Commands\TransferRecord\TransferRecordCommand;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\CurrentRun;
use Domain\Books\Data\CreateBookData;
use Domain\Books\Jobs\DockNewBook;
use Domain\Books\Jobs\MarkNewBook;
use Domain\Books\Models\Book;
use Domain\Books\Support\BookProjectFinder;
use Generator;

#[Handles(CreateBookCommand::class)]
final readonly class CreateBookHandler extends CommandHandler
{
    public function __construct(
        private BookProjectFinder $projects,
        private CurrentRun $run,
        private CommandBus $commands,
    ) {}

    /**
     * Creates the book about its project, or about the one its maker works in, if any, and hands it to who writes it. A
     * book made in a chat is docked and marked there.
     *
     * @param  Actor  $actor
     * @param  CreateBookData  $data
     * @return Generator<int, Job, mixed, Book>
     */
    public function handle(Actor $actor, CreateBookData $data): Generator
    {
        $project = $data->project->map($this->projects->named(...))->orElse($this->projects->ofWork($actor));

        $book = Book::create($actor, $project, $data);

        foreach ($data->writer->reject($actor->actorId()) as $writerId) {
            $this->commands->dispatch(new TransferRecordCommand(RecordReference::of($book)->toText(), $writerId));
        }

        yield new DockNewBook($book->id);
        yield new MarkNewBook($book->id, $this->run->origin());

        return $book;
    }
}
