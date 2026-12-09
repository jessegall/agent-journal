<?php

declare(strict_types=1);

namespace Domain\Tasks\Dtos\Support;

use App\Support\IdList;
use Domain\Tasks\Enums\TaskStatus;
use Illuminate\Database\Query\Builder;
use PhpOption\None;
use PhpOption\Option;

/**
 * Which tasks a list holds: a title search, the states to keep (none keeps every state), and the ids it keeps to or
 * leaves out when it is narrowed to them.
 */
final readonly class TaskListQuery
{
    /**
     * @param  list<TaskStatus>  $states
     * @param  Option<list<string>>  $amongIds
     * @param  Option<Builder>  $amongSelected
     * @param  Option<Builder>  $outsideSelected
     */
    public function __construct(
        public string|null $search,
        public array $states,
        public Option $amongIds = new None(),
        public Option $amongSelected = new None(),
        public Option $outsideSelected = new None(),
    ) {}

    /**
     * The same list kept to the tasks of these ids.
     *
     * @param  string|list<string>  ...$ids
     */
    public function among(array|string ...$ids): self
    {
        $flatIds = IdList::flatten($ids);

        $amongIds = Option::fromValue($flatIds);

        return new self($this->search, $this->states, $amongIds);
    }

    /**
     * The same list kept to the tasks whose ids the query selects.
     */
    public function amongSelected(Builder $ids): self
    {
        $amongSelected = Option::fromValue($ids);

        return new self($this->search, $this->states, new None(), $amongSelected);
    }

    /**
     * The same list without the tasks whose ids the query selects.
     */
    public function outsideSelected(Builder $ids): self
    {
        $outsideSelected = Option::fromValue($ids);

        return new self($this->search, $this->states, new None(), new None(), $outsideSelected);
    }
}
