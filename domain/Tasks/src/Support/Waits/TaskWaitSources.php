<?php

declare(strict_types=1);

namespace Domain\Tasks\Support\Waits;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\Option;
use Domain\Tasks\Contracts\TaskWaitSource;

/**
 * Finds the source of a type of wait among those the domains and extensions bring.
 */
final readonly class TaskWaitSources
{
    public function __construct(private Journal $journal) {}

    /**
     * The sources of the domains that are on.
     *
     * @return list<TaskWaitSource>
     */
    public function all(): array
    {
        return $this->journal->extensions()->implementing(TaskWaitSource::class)->make();
    }

    /**
     * The source of the type; none when no domain that is on brings it.
     *
     * @param  string  $type
     * @return Option<TaskWaitSource>
     */
    public function of(string $type): Option
    {
        return Option::fromValue(array_find(
            $this->all(),
            static fn (TaskWaitSource $source): bool => $source->type() === $type,
        ));
    }
}
