<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\Contracts\ListSource;
use App\Engine\Domains\GroupSlice;
use App\Engine\Domains\GroupSliceTable;
use App\Engine\Domains\RecordTally;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\Contracts\TransferableRecord;
use App\Enums\Icon;
use App\Http\Data\ListGroupData;
use App\Http\Data\ListSectionData;
use App\Http\Data\PageActionData;
use App\Http\Dto\ChosenOwnerGroup;
use App\Http\Dto\GroupedList;
use App\Http\Dto\OwnerGroup;
use App\Http\Dto\OwnerGroupAgent;
use App\Http\Dto\OwnerGroupTally;
use App\Http\Enums\OwnerGroupRank;
use App\Http\Menus\RecordShareMenuExtension;
use App\Http\Requests\PanelListRequest;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Puts the records of a list page in groups by whose they are. A short list shows every record; a long one shows the first
 * few of each group, and more of one when a user asks for them.
 */
final readonly class GroupedListReader
{
    /**
     * The most records a list shows whole.
     */
    private const int SHORT_LIST = 50;

    /**
     * How many records a group of a long list shows first.
     */
    private const int FIRST_SIZE = 5;

    /**
     * How many records each further request for more of a group adds.
     */
    private const int NEXT_SIZE = 50;

    /**
     * How many chats of a long list without sections start open.
     */
    private const int OPEN_CHATS = 3;

    /**
     * How many groups a section of a long list shows first.
     */
    private const int GROUPS_OF_SECTION = 4;

    public function __construct(
        private OwnerGroupReader $ownerGroups,
        private RecordSharingReader $sharings,
        private ActorNameReader $names,
        private CurrentActor $viewer,
        private PanelListRequest $request,
        private ListPageAddress $address,
    ) {}

    /**
     * The records the filter leaves, in their groups.
     *
     * @template TRecord of object
     *
     * @param  ListSource<TRecord>  $source
     * @param  literal-string  $ownerColumn
     * @param  Closure(Builder<covariant Model>): void  $filter
     * @param  Option<StatusSections>  $sections  none for a page without sections
     * @param  Option<ChosenOwnerGroup>  $chosen  the group of owners the filter leaves, when one is chosen
     * @return GroupedList<TRecord&Model>
     */
    public function read(
        ListSource $source,
        string $ownerColumn,
        Closure $filter,
        Option $sections = new None(),
        Option $chosen = new None(),
    ): GroupedList {
        $columns = $sections->isDefined() ? [StatusSections::COLUMN, $ownerColumn] : [$ownerColumn];
        $tallies = $source->tallies($columns, $filter);
        $total = array_sum(array_column($tallies, 'total'));

        $owners = $this->ownerGroups->groupsOf(array_map(OwnerGroupReader::ownerOf(...), $tallies));
        $all = self::groupsOf($tallies, self::groupOfEachOwner($owners, $chosen), $sections);
        $shown = $this->shownOf($all, $total);
        $sizes = $this->sizesOf($shown, $total);

        $first = $source->firstOfEach(new GroupSliceTable($columns, self::slicesOf($shown, $sizes)), $filter);
        $records = array_map(static fn (int $group): array => $first[$group] ?? [], array_keys($shown));
        $startsFolded = $total > self::SHORT_LIST && $sections->isEmpty();

        return new GroupedList(
            $total,
            self::sectionsOf($tallies, $all, $shown, $sections),
            $this->groupDataOf($shown, $sizes, $records, $startsFolded, $chosen),
            $records,
            $this->ownerNamesOf($shown, $records, $ownerColumn, $owners),
            $this->sharingsOf($records),
        );
    }

    /**
     * The group the records of each owner stand in: its own, or that of the chosen one while the list is filtered by it.
     *
     * @param  array<string, OwnerGroup>  $owners  by the id of the owner
     * @param  Option<ChosenOwnerGroup>  $chosen
     * @return array<string, OwnerGroup>
     */
    private static function groupOfEachOwner(array $owners, Option $chosen = new None()): array
    {
        $groups = $owners;

        foreach ($chosen as $only) {
            foreach (array_keys($owners) as $ownerId) {
                $groups[$ownerId] = $only->groupOf((string) $ownerId);
            }
        }

        return $groups;
    }

    /**
     * The groups in the order they stand: those of the first section first, and within one by rank.
     *
     * @param  list<RecordTally>  $tallies
     * @param  array<string, OwnerGroup>  $owners  the group of each owner, by its id
     * @param  Option<StatusSections>  $sections
     * @return list<OwnerGroupTally>
     */
    private static function groupsOf(array $tallies, array $owners, Option $sections = new None()): array
    {
        $tallied = [];
        $sectionByKey = [];

        foreach ($tallies as $tally) {
            $section = $sections->map(static fn (StatusSections $all): string => $all->keyOf((string) $tally->values[0]));
            $group = $owners[OwnerGroupReader::ownerOf($tally)];
            $key = $section->getOrElse('');

            $sectionByKey[$key] = $section;
            $tallied[$key][$group->key]['group'] ??= $group;
            $tallied[$key][$group->key]['tallies'][] = $tally;
        }

        $groups = [];
        $order = $sections->map(static fn (StatusSections $all): array => $all->keys())->getOrElse(['']);

        foreach (array_intersect($order, array_keys($tallied)) as $key) {
            $ofSection = [];

            foreach ($tallied[$key] as $one) {
                $ofSection[] = new OwnerGroupTally($one['group'], $one['tallies'], $sectionByKey[$key]);
            }

            array_push($groups, ...OwnerGroupTally::inOrder($ofSection));
        }

        return $groups;
    }

    /**
     * The groups the list shows: every one of a short list or one without sections, and of a long one the first few of
     * each section until a user asks for all of them.
     *
     * @param  list<OwnerGroupTally>  $groups
     * @param  int  $total  how many records the list holds
     * @return list<OwnerGroupTally>
     */
    private function shownOf(array $groups, int $total): array
    {
        if ($total <= self::SHORT_LIST) {
            return $groups;
        }

        $counts = [];
        $shown = [];

        foreach ($groups as $group) {
            $section = $group->section->getOrElse('');
            $counts[$section] = ($counts[$section] ?? 0) + 1;

            $showsAll = $group->section->isEmpty() || $this->request->pageCountOf($section) > 1;

            if ($showsAll || $counts[$section] <= self::GROUPS_OF_SECTION) {
                $shown[] = $group;
            }
        }

        return $shown;
    }

    /**
     * How many records of each group the list shows at most: all of a short list.
     *
     * @param  list<OwnerGroupTally>  $groups
     * @param  int  $total  how many records the list holds
     * @return list<int>
     */
    private function sizesOf(array $groups, int $total): array
    {
        if ($total <= self::SHORT_LIST) {
            return array_map(static fn (): int => $total, $groups);
        }

        return array_map($this->sizeOf(...), $groups);
    }

    /**
     * How many records of the group a long list shows.
     */
    private function sizeOf(OwnerGroupTally $group): int
    {
        return self::FIRST_SIZE + self::NEXT_SIZE * ($this->request->pageCountOf($group->key()) - 1);
    }

    /**
     * The groups as the page draws them. A chosen chat needs no head within a section, as the page says which one it is.
     *
     * @param  list<OwnerGroupTally>  $groups
     * @param  list<int>  $sizes
     * @param  list<list<Model>>  $records  those of each group
     * @param  bool  $startsFolded  whether all but the first chats start folded
     * @param  Option<ChosenOwnerGroup>  $chosen
     * @return list<ListGroupData>
     */
    private function groupDataOf(
        array $groups,
        array $sizes,
        array $records,
        bool $startsFolded,
        Option $chosen = new None(),
    ): array {
        $chatCount = 0;
        $data = [];

        foreach ($groups as $position => $tally) {
            $chatCount += (int) $tally->isChat();
            $startsOpen = $tally->isChat() && $chatCount <= self::OPEN_CHATS;
            $isChosen = $chosen->isDefined() && $tally->group->rank !== OwnerGroupRank::Shared;

            $data[] = ListGroupData::of(
                $this->withWayToIt($tally, $chosen),
                size: $sizes[$position],
                isFolded: $startsFolded && $chosen->isEmpty() && ! $startsOpen,
                hasHead: ! $isChosen || $tally->section->isEmpty(),
                handOver: self::handOverOf($tally, $records[$position]),
            );
        }

        return $data;
    }

    /**
     * The group with the action that filters the list by it, which a list that is filtered so already does not need.
     *
     * @param  OwnerGroupTally  $tally
     * @param  Option<ChosenOwnerGroup>  $chosen
     * @return OwnerGroupTally
     */
    private function withWayToIt(OwnerGroupTally $tally, Option $chosen = new None()): OwnerGroupTally
    {
        if ($chosen->isDefined()) {
            return $tally;
        }

        return $tally->openedAloneBy($this->onlyActionOf($tally->group));
    }

    /**
     * The action that hands over what a deleted agent left; none for another agent, and for records that go to nobody
     * else.
     *
     * @param  OwnerGroupTally  $tally
     * @param  list<Model>  $records
     * @return Option<PageActionData>
     */
    private static function handOverOf(OwnerGroupTally $tally, array $records): Option
    {
        if (! $tally->group->isGone || $records === [] || ! $records[0] instanceof TransferableRecord) {
            return None::create();
        }

        $type = $records[0]->getMorphClass();

        return $tally->group->agent->map(
            static fn (OwnerGroupAgent $agent): PageActionData => RecordShareMenuExtension::handOverAll(
                $type,
                $agent->actorId,
                $tally->totalOf($agent->actorId),
            ),
        );
    }

    /**
     * The action that filters the list by the group.
     */
    private function onlyActionOf(OwnerGroup $group): PageActionData
    {
        $label = __('core.list.owner_groups.only', ['label' => $group->label]);

        return PageActionData::visit($label, $this->address->ofOwner($group->key))->withIcon(Icon::Filter);
    }

    /**
     * The records the list shows of each group, once for every owner and status in it.
     *
     * @param  list<OwnerGroupTally>  $groups
     * @param  list<int>  $sizes
     * @return list<GroupSlice>
     */
    private static function slicesOf(array $groups, array $sizes): array
    {
        $slices = [];

        foreach ($groups as $position => $group) {
            foreach ($group->values() as $values) {
                $slices[] = new GroupSlice($position, $sizes[$position], $values);
            }
        }

        return $slices;
    }

    /**
     * The sections with how many records each holds and how many of its groups are left out.
     *
     * @param  list<RecordTally>  $tallies
     * @param  list<OwnerGroupTally>  $all
     * @param  list<OwnerGroupTally>  $shown
     * @param  Option<StatusSections>  $sections
     * @return list<ListSectionData>
     */
    private static function sectionsOf(
        array $tallies,
        array $all,
        array $shown,
        Option $sections = new None(),
    ): array {
        $hidden = array_count_values(self::sectionKeysOf($all));

        foreach (array_count_values(self::sectionKeysOf($shown)) as $key => $count) {
            $hidden[$key] -= $count;
        }

        $data = $sections->map(static fn (StatusSections $byStatus): array => $byStatus->sectionsOf($tallies));

        return array_map(
            static fn (ListSectionData $section): ListSectionData => $section->hidingGroups($hidden[$section->key] ?? 0),
            $data->getOrElse([]),
        );
    }

    /**
     * The key of the section each group stands in.
     *
     * @param  list<OwnerGroupTally>  $groups
     * @return list<string>
     */
    private static function sectionKeysOf(array $groups): array
    {
        return array_merge(...array_map(static fn (OwnerGroupTally $group): array => [...$group->section], $groups));
    }

    /**
     * Whose each record is, by the id of the record; one whose group says so already is left out.
     *
     * @param  list<OwnerGroupTally>  $groups
     * @param  list<list<Model>>  $records  those of each group
     * @param  string  $ownerColumn
     * @param  array<string, OwnerGroup>  $owners  the group of each owner, by its id
     * @return array<string, string>
     */
    private function ownerNamesOf(array $groups, array $records, string $ownerColumn, array $owners): array
    {
        $ownerIds = [];

        foreach ($groups as $position => $tally) {
            foreach ($records[$position] as $record) {
                $owner = Option::fromValue($record->getRawOriginal($ownerColumn));

                foreach ($owner->filter($tally->group->isNamedOnRecords(...)) as $ownerId) {
                    $ownerIds[$record->getKey()] = $ownerId;
                }
            }
        }

        $chatNames = [];

        foreach ($groups as $position => $tally) {
            if ($tally->group->rank === OwnerGroupRank::Shared) {
                $chatNames += self::chatNamesOf($records[$position], $ownerColumn, $owners);
            }
        }

        $viewerId = $this->viewer->actor()->actorId();
        $names = $this->names->namesOf(array_values(array_unique($ownerIds)));

        if (array_key_exists($viewerId, $names)) {
            $names[$viewerId] = __('core.list.owner_groups.you');
        }

        return $chatNames + array_filter(array_map(static fn (string $id): string => $names[$id] ?? '', $ownerIds));
    }

    /**
     * The chat each record comes from, by the id of the record; one that comes from none is left out.
     *
     * @param  list<Model>  $records
     * @param  string  $ownerColumn
     * @param  array<string, OwnerGroup>  $owners
     * @return array<string, string>
     */
    private static function chatNamesOf(array $records, string $ownerColumn, array $owners): array
    {
        $names = [];

        foreach ($records as $record) {
            $group = $owners[$record->getRawOriginal($ownerColumn) ?? OwnerGroupReader::NOBODY];

            if ($group->rank === OwnerGroupRank::Chat) {
                $names[$record->getKey()] = $group->label;
            }
        }

        return $names;
    }

    /**
     * The words on who finds each record as well, by the id of the record.
     *
     * @param  list<list<Model>>  $records  those of each group
     * @return array<string, string>
     */
    private function sharingsOf(array $records): array
    {
        $all = array_merge(...$records);

        if ($all === []) {
            return [];
        }

        $ids = array_map(static fn (Model $record): string => $record->getKey(), $all);

        return $this->sharings->wordsOf($all[0]->getMorphClass(), $ids);
    }
}
