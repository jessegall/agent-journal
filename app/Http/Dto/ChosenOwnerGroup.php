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
        $column = $query->qualifyColumn($ownerColumn);
        $ownerIds = array_values(array_diff($this->ownerIds, [OwnerGroupReader::NOBODY]));
        $hasUnowned = count($ownerIds) < count($this->ownerIds);
        $type = $query->getModel()->getMorphClass();

        $query->where(function (Builder $found) use ($query, $column, $ownerIds, $hasUnowned, $type): void {
            $found->whereIn($column, $ownerIds);

            if ($hasUnowned) {
                $found->orWhereNull($column);
            }

            if ($this->audiences !== []) {
                $shared = RecordShare::query()->recordIdsWithAny($type, $this->audiences);

                $found->orWhereIn($query->qualifyColumn('id'), $shared);
            }
        });
    }
}
