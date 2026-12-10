<?php

declare(strict_types=1);

namespace Domain\Plans\Dtos\Support;

use App\Support\IdList;
use Domain\Plans\Enums\PlanStatus;
use PhpOption\None;
use PhpOption\Option;

/**
 * Which plans a list holds and in what order: a title search, the states to keep (none keeps every state), the plan
 * the caller works on first, and the plans it may hold when the list keeps only those.
 *
 * @deprecated
 */
final readonly class PlanListQuery
{
    /**
     * @param  list<PlanStatus>  $states
     * @param  Option<string>  $focused
     * @param  Option<list<string>>  $heldIds
     */
    public function __construct(
        public string|null $search,
        public array $states,
        public Option $focused,
        public Option $heldIds,
    ) {}

    /**
     * Every plan of the states the search finds, with the plan in focus, kept to no ids.
     *
     * @param  list<PlanStatus>  $states
     * @param  Option<string>  $focused
     */
    public static function of(string|null $search, array $states, Option $focused): self
    {
        return new self($search, $states, $focused, None::create());
    }

    /**
     * The same list kept to the plans of these ids.
     *
     * @param  string|list<string>  ...$ids
     */
    public function among(array|string ...$ids): self
    {
        $flatIds = IdList::flatten($ids);

        $heldIds = Option::fromValue($flatIds);

        return new self($this->search, $this->states, $this->focused, $heldIds);
    }
}
