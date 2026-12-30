<?php

declare(strict_types=1);

namespace App\Http\Dto;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\Dto\Audience;
use App\Engine\Records\Models\RecordShare;
use App\Http\Support\OwnerGroupReader;
use Illuminate\Database\Eloquent\Builder;

/**
 * The one group of owners a list is narrowed to, such as those of a chat: its records, and in a group of their own those
 * shared with its agent.
 */
final readonly class ChosenOwnerGroup
{
    /**
     * @param  OwnerGroup  $group
     * @param  list<string>  $ownerIds  with the key of nobody for records without an owner
     * @param  list<Audience>  $audiences  what the agent belongs to
     * @param  Option<OwnerGroup>  $sharedGroup  what is shared with its agent; none for a group without one
     */
    public function __construct(
        public OwnerGroup $group,
        private array $ownerIds,
        private array $audiences = [],
        private Option $sharedGroup = new None(),
    ) {}

    /**
     * What the agent of the group belongs to; none for a group without one.
     *
     * @return list<Audience>
     */
    public function audiences(): array
    {
        return $this->audiences;
    }

    /**
     * The group the records of the owner stand in while this one is chosen.
     */
    public function groupOf(string $ownerId): OwnerGroup
    {
        if (in_array($ownerId, $this->ownerIds, true)) {
            return $this->group;
        }

        return $this->sharedGroup->getOrElse($this->group);
    }

    /**
     * Keeps the records of its owners and those shared with its agent.
     *
     * @param  Builder<*>  $query
     * @param  string  $ownerColumn
     */
    public function filter(Builder $query, string $ownerColumn): void
    {
        $query->where(function (Builder $found) use ($query, $ownerColumn): void {
            $this->keepOwned($found, $query->qualifyColumn($ownerColumn));
            $this->keepShared($found, $query);
        });
    }

    /**
     * Keeps the records of its owners.
     *
     * @param  Builder<*>  $found
     * @param  string  $column
     */
    private function keepOwned(Builder $found, string $column): void
    {
        $ownerIds = array_values(array_diff($this->ownerIds, [OwnerGroupReader::NOBODY]));

        $found->whereIn($column, $ownerIds);

        if (count($ownerIds) < count($this->ownerIds)) {
            $found->orWhereNull($column);
        }
    }

    /**
     * Keeps the records of the query that are shared with its agent as well.
     *
     * @param  Builder<*>  $found
     * @param  Builder<*>  $query
     */
    private function keepShared(Builder $found, Builder $query): void
    {
        if ($this->audiences === []) {
            return;
        }

        $shared = RecordShare::query()->recordIdsWithAny($query->getModel()->getMorphClass(), $this->audiences);

        $found->orWhereIn($query->qualifyColumn('id'), $shared);
    }
}
