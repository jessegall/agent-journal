<?php

declare(strict_types=1);

namespace App\Engine\Shell\Commands\CreateJournalProcess;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Records\RecordReference;
use App\Engine\Shell\Data\CreateJournalProcessData;
use App\Engine\Shell\Enums\LineTurn;
use App\Engine\Shell\Jobs\StartProcess;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\ProcessQueue;
use Generator;

#[Handles(CreateJournalProcessCommand::class)]
final readonly class CreateJournalProcessHandler extends CommandHandler
{
    public function __construct(private ActorResolver $actors, private ProcessQueue $queue) {}

    /**
     * Creates the process for who set the work off, and starts what has a turn in the line now.
     *
     * @param  CreateJournalProcessData  $data
     * @param  LineTurn  $turn
     * @return Generator<int, StartProcess>
     */
    public function handle(CreateJournalProcessData $data, LineTurn $turn): Generator
    {
        if (Process::query()->forWork(RecordReference::fromText($data->journalWork))->exists()) {
            return;
        }

        Process::createOfJournal($this->actors->actorOf($data->actorId), $data, $turn);

        yield from $this->queue->fill();
    }
}
