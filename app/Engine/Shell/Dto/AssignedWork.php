<?php

declare(strict_types=1);

namespace App\Engine\Shell\Dto;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Engine\Shell\Contracts\JournalWork;

/**
 * The work of one process of the journal, with the domain that does it.
 */
final readonly class AssignedWork
{
    public function __construct(private JournalWork $worker, private RecordReference $work) {}

    /**
     * Hands the work to its worker.
     */
    public function start(): void
    {
        $this->worker->start($this->work);
    }

    /**
     * Ends the work.
     */
    public function stop(): void
    {
        $this->worker->stop($this->work);
    }

    /**
     * Whether the actor may stop the work.
     */
    public function isStoppableBy(Actor $actor): bool
    {
        return $this->worker->isStoppableBy($this->work, $actor);
    }

    /**
     * What the work reported so far; none when it reported nothing.
     *
     * @return Option<string>
     */
    public function output(): Option
    {
        return $this->worker->outputOf($this->work);
    }

    /**
     * The exit code of work that ended; none while it waits or goes on.
     *
     * @return Option<int>
     */
    public function exitCode(): Option
    {
        return $this->worker->exitCodeOf($this->work);
    }
}
