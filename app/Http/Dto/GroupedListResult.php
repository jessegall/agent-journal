<?php

declare(strict_types=1);

namespace App\Http\Dto;

use App\Http\Data\ListGroupData;
use App\Http\Data\ListPageItemData;
use App\Http\Data\ListSectionData;
use Illuminate\Database\Eloquent\Model;

/**
 * The records of a list page in groups by whose they are, within a section when the page has those.
 *
 * @template TRecord of Model
 */
final readonly class GroupedListResult
{
    /**
     * @param  int  $total
     * @param  list<list<TRecord>>  $records  those of each group, in the order of the groups
     * @param  list<ListSectionData>  $sections
     * @param  list<ListGroupData>  $groups  in the order they stand
     * @param  array<string, string>  $ownerNames  whose each record is, by its id; not there where the group says so
     * @param  array<string, string>  $sharings  the words on who finds each record as well, by its id
     * @param  int  $hiddenGroupCount  how many groups of a list without sections are left out
     */
    public function __construct(
        public int $total,
        private array $records,
        public array $sections = [],
        public array $groups = [],
        private array $ownerNames = [],
        private array $sharings = [],
        public int $hiddenGroupCount = 0,
    ) {}

    /**
     * The list with the sections its groups stand in.
     *
     * @param  list<ListSectionData>  $sections
     * @return self<TRecord>
     */
    public function withSections(array $sections): self
    {
        return clone ($this, ['sections' => $sections]);
    }

    /**
     * The list with its groups, one for each list of records.
     *
     * @param  list<ListGroupData>  $groups  in the order they stand
     * @return self<TRecord>
     */
    public function withGroups(array $groups): self
    {
        return clone ($this, ['groups' => $groups]);
    }

    /**
     * The list without as many of its groups.
     *
     * @param  int  $count
     * @return self<TRecord>
     */
    public function hidingGroups(int $count): self
    {
        return clone ($this, ['hiddenGroupCount' => $count]);
    }

    /**
     * The list with whose each record is.
     *
     * @param  array<string, string>  $ownerNames  by the id of the record; not there where the group says so
     * @return self<TRecord>
     */
    public function withOwnerNames(array $ownerNames): self
    {
        return clone ($this, ['ownerNames' => $ownerNames]);
    }

    /**
     * The list with the words on who finds each record as well.
     *
     * @param  array<string, string>  $sharings  by the id of the record
     * @return self<TRecord>
     */
    public function withSharings(array $sharings): self
    {
        return clone ($this, ['sharings' => $sharings]);
    }

    /**
     * Every record it shows, group by group.
     *
     * @return list<TRecord>
     */
    public function records(): array
    {
        return array_merge(...$this->records);
    }

    /**
     * The items of the records in their groups, each with whose it is and who finds it as well.
     *
     * @param  list<ListPageItemData>  $items  in the order of the records
     * @return list<ListPageItemData>
     */
    public function itemsInGroups(array $items): array
    {
        $placed = [];

        foreach ($this->groups as $position => $group) {
            foreach ($this->records[$position] as $record) {
                $placed[] = $this->described($items[count($placed)]->inOwnerGroup($group), $record->getKey());
            }
        }

        return $placed;
    }

    /**
     * The item of the record with whose it is and who finds it as well.
     */
    private function described(ListPageItemData $item, string $recordId): ListPageItemData
    {
        $described = $item;

        foreach (array_intersect_key($this->ownerNames, [$recordId => true]) as $name) {
            $described = $described->namingOwner($name);
        }

        foreach (array_intersect_key($this->sharings, [$recordId => true]) as $words) {
            $described = $described->withSharing($words);
        }

        return $described;
    }

    /**
     * How many records a search left and in how many groups, in words.
     */
    public function foundWords(): string
    {
        $labels = array_map(static fn (ListGroupData $group): string => $group->label, $this->groups);

        $groupCount = count(array_unique($labels)) + $this->hiddenGroupCount;

        return implode(' · ', [
            __('core.list.owner_landing.found', ['count' => $this->total]),
            trans_choice('core.list.owner_landing.groups', $groupCount),
        ]);
    }
}
