<?php

declare(strict_types=1);

namespace App\Engine\Shell;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Engine\Shell\Contracts\JournalWork;
use App\Engine\Shell\Dto\AssignedWork;
use App\Engine\Shell\Exceptions\ProcessRefused;
use App\Engine\Shell\Models\Process;

/**
 * Finds the work a process of the journal does, with the domain that does it.
 */
final readonly class JournalWorkReader
{
    public function __construct(private Journal $journal) {}

    /**
     * The work of the process with the id; none for a process of an agent, and for work no enabled domain does.
     *
     * @param  string  $processId
     * @return Option<AssignedWork>
     */
    public function findWork(string $processId): Option
    {
        return Process::query()->withoutOutput()->whereKey($processId)->option()->flatMap($this->workOf(...));
    }

    /**
     * The work of the process; none for a process of an agent, and for work no enabled domain does.
     *
     * @param  Process  $process
     * @return Option<AssignedWork>
     */
    public function workOf(Process $process): Option
    {
        return $process->journalWork()->flatMap($this->assignedWorkOf(...));
    }

    /**
     * Refuses an actor that may not stop the work the process does; a process of an agent has none.
     *
     * @param  Process  $process
     * @param  Option<Actor>  $actor  none for a stop the journal decides on itself
     */
    public function assertStoppable(Process $process, Option $actor = new None()): void
    {
        foreach ($this->workOf($process) as $work) {
            if ($actor->filter(static fn (Actor $stopper): bool => ! $work->isStoppableBy($stopper))->isDefined()) {
                throw ProcessRefused::notStoppable($process->shownName());
            }
        }
    }

    /**
     * The work on the record, with the domain that does it.
     *
     * @param  RecordReference  $work
     * @return Option<AssignedWork>
     */
    private function assignedWorkOf(RecordReference $work): Option
    {
        $workers = $this->journal->extensions()->implementing(JournalWork::class)->make();
        $worker = array_find($workers, static fn (JournalWork $worker): bool => $worker->isFor($work));

        return Option::fromValue($worker)
            ->map(static fn (JournalWork $found): AssignedWork => new AssignedWork($found, $work));
    }
}
