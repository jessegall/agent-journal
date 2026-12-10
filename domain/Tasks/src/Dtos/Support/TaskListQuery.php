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
 *
 * @deprecated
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
        public Option $amongIds,
        public Option $amongSelected,
        public Option $outsideSelected,
    ) {}

    /**
     * Every task of the states the search finds, kept to no ids.
     *
     * @param  list<TaskStatus>  $states
     */
    public static function of(string|null $search, array $states): self
    {
        $none = None::create();

        return new self($search, $states, $none, $none, $none);
    }

    /**
     * The same list kept to the tasks of these ids.
     *
     * @param  string|list<string>  ...$ids
     */
    public function among(array|string ...$ids): self
    {
        $flatIds = IdList::flatten($ids);

        $amongIds = Option::fromValue($flatIds);

        return new self($this->search, $this->states, $amongIds, None::create(), None::create());
    }

    /**
     * The same list kept to the tasks whose ids the query selects.
     */
    public function amongSelected(Builder $ids): self
    {
        $amongSelected = Option::fromValue($ids);

        return new self($this->search, $this->states, None::create(), $amongSelected, None::create());
    }

    /**
     * The same list without the tasks whose ids the query selects.
     */
    public function outsideSelected(Builder $ids): self
    {
        $outsideSelected = Option::fromValue($ids);

        return new self($this->search, $this->states, None::create(), None::create(), $outsideSelected);
    }
}
