<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\Contracts\ListSource;
use App\Engine\Domains\RecordPlace;
use App\Engine\Domains\RecordPlaces;
use App\Engine\Domains\RecordTally;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\Contracts\TransferableRecord;
use App\Enums\Icon;
use App\Http\Data\ListGroupData;
use App\Http\Data\ListSectionData;
use App\Http\Data\PageActionData;
use App\Http\Dto\ChosenOwners;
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
     * @param  Option<StatusSections>  $sections  none for a page without sections
     * @param  Closure(Builder<covariant Model>): void  $filter
     * @param  Option<ChosenOwners>  $chosen  the group of owners the filter leaves, when one is chosen
     * @return GroupedList<TRecord&Model>
     */
    public function read(
        ListSource $source,
        string $ownerColumn,
        Option $sections,
        Closure $filter,
        Option $chosen,
    ): GroupedList {
        $columns = $sections->isDefined() ? [StatusSections::COLUMN, $ownerColumn] : [$ownerColumn];
        $tallies = $source->tallies($columns, $filter);
        $total = array_sum(array_column($tallies, 'total'));
        $isLong = $total > self::SHORT_LIST;

        $owners = $this->ownerGroups->groupsOf(array_map(OwnerGroupReader::ownerOf(...), $tallies));
        $all = self::groupsOf($tallies, $sections, self::placedIn($owners, $chosen));
        $shown = $isLong ? $this->shownOf($all) : $all;
        $sizes = array_map(fn (OwnerGroupTally $group): int => $isLong ? $this->sizeOf($group) : $total, $shown);

        $places = new RecordPlaces($columns, self::placesOf($shown, $sizes));

        $first = $source->firstOfEach($places, $filter);
        $records = array_map(static fn (int $place): array => $first[$place] ?? [], array_keys($shown));
        $groups = $this->groupDataOf($shown, $sizes, $records, $isLong && $sections->isEmpty(), $chosen);

        return new GroupedList(
            $total,
            self::sectionsOf($sections, $tallies, $all, $shown),
            $groups,
            $records,
            $this->ownerNamesOf($shown, $records, $ownerColumn, $owners),
            $this->sharingsOf(array_merge(...$records)),
        );
    }

    /**
     * The group the records of each owner stand in: its own, or that of the chosen one while the list is narrowed to it.
     *
     * @param  array<string, OwnerGroup>  $owners  by the id of the owner
     * @param  Option<ChosenOwners>  $chosen
     * @return array<string, OwnerGroup>
     */
    private static function placedIn(array $owners, Option $chosen): array
    {
        foreach ($chosen as $only) {
            return array_combine(array_keys($owners), array_map(
                static fn (int|string $ownerId): OwnerGroup => $only->groupOf((string) $ownerId),
                array_keys($owners),
            ));
        }

        return $owners;
    }

    /**
     * The groups in the order they stand: those of the first section first, and within one by rank.
     *
     * @param  list<RecordTally>  $tallies
     * @param  Option<StatusSections>  $sections
     * @param  array<string, OwnerGroup>  $owners  the group of each owner, by its id
     * @return list<OwnerGroupTally>
     */
    private static function groupsOf(array $tallies, Option $sections, array $owners): array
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
            $ofSection = array_map(
                static fn (array $one): OwnerGroupTally => new OwnerGroupTally(
                    $one['group'],
                    $sectionByKey[$key],
                    $one['tallies'],
                ),
                array_values($tallied[$key]),
            );

            array_push($groups, ...OwnerGroupTally::inOrder($ofSection));
        }

        return $groups;
    }

    /**
     * The groups a long list shows: the first few of each section until a user asks for all of them, and every one of a
     * list without sections.
     *
     * @param  list<OwnerGroupTally>  $groups
     * @return list<OwnerGroupTally>
     */
    private function shownOf(array $groups): array
    {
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
     * @param  bool  $isLong  whether all but the first chats start folded
     * @param  Option<ChosenOwners>  $chosen
     * @return list<ListGroupData>
     */
    private function groupDataOf(
        array $groups,
        array $sizes,
        array $records,
        bool $isLong,
        Option $chosen,
    ): array {
        $chatCount = 0;
        $data = [];

        foreach ($groups as $position => $tally) {
            $chatCount += (int) $tally->isChat();
            $startsOpen = $tally->isChat() && $chatCount <= self::OPEN_CHATS;
            $isChosen = $chosen->isDefined() && $tally->group->rank !== OwnerGroupRank::Shared;

            $data[] = ListGroupData::of(
                $chosen->isDefined() ? $tally : $tally->openedAloneBy($this->onlyActionOf($tally->group)),
                size: $sizes[$position],
                isFolded: $isLong && $chosen->isEmpty() && ! $startsOpen,
                hasHead: ! ($isChosen && $tally->section->isDefined()),
                handOver: self::handOverOf($tally, $records[$position]),
            );
        }

        return $data;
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
     * The action that narrows the list to the group.
     */
    private function onlyActionOf(OwnerGroup $group): PageActionData
    {
        $label = __('core.list.owner_groups.only', ['label' => $group->label]);

        return PageActionData::visit($label, $this->address->ofOwner($group->key))->withIcon(Icon::Filter);
    }

    /**
     * The place of each group in the list, once for every owner and status in it.
     *
     * @param  list<OwnerGroupTally>  $groups
     * @param  list<int>  $sizes
     * @return list<RecordPlace>
     */
    private static function placesOf(array $groups, array $sizes): array
    {
        $places = [];

        foreach ($groups as $position => $group) {
            foreach ($group->values() as $values) {
                $places[] = new RecordPlace($position, $sizes[$position], $values);
            }
        }

        return $places;
    }

    /**
     * The sections with how many records each holds and how many of its groups are left out.
     *
     * @param  Option<StatusSections>  $sections
     * @param  list<RecordTally>  $tallies
     * @param  list<OwnerGroupTally>  $all
     * @param  list<OwnerGroupTally>  $shown
     * @return list<ListSectionData>
     */
    private static function sectionsOf(Option $sections, array $tallies, array $all, array $shown): array
    {
        $hidden = array_count_values(self::sectionKeysOf($all));

        foreach (array_count_values(self::sectionKeysOf($shown)) as $key => $count) {
            $hidden[$key] -= $count;
        }

        return $sections
            ->map(static fn (StatusSections $byStatus): array => array_map(
                static fn (ListSectionData $section): ListSectionData => $section->hidingGroups(
                    $hidden[$section->key] ?? 0,
                ),
                $byStatus->sectionsOf($tallies),
            ))
            ->getOrElse([]);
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
     * @param  list<Model>  $records
     * @return array<string, string>
     */
    private function sharingsOf(array $records): array
    {
        if ($records === []) {
            return [];
        }

        $ids = array_map(static fn (Model $record): string => $record->getKey(), $records);

        return $this->sharings->wordsOf($records[0]->getMorphClass(), $ids);
    }
}
