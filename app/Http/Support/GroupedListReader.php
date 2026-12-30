<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\Contracts\ListSource;
use App\Engine\Domains\GroupSlice;
use App\Engine\Domains\GroupSliceTable;
use App\Engine\Domains\QueryPlans\Attributes\ReadsWholeTable;
use App\Engine\Domains\RecordTally;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\Contracts\TransferableRecord;
use App\Enums\Icon;
use App\Http\Data\ListGroupData;
use App\Http\Data\ListSectionData;
use App\Http\Data\PageActionData;
use App\Http\Dto\ChosenOwnerGroup;
use App\Http\Dto\GroupedListResult;
use App\Http\Dto\OwnerGroup;
use App\Http\Dto\OwnerGroupAgent;
use App\Http\Dto\OwnerGroupTally;
use App\Http\Menus\RecordShareMenuExtension;
use App\Http\Requests\PanelListRequest;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Puts the records of a list page in groups by whose they are. A short list shows every record; a long one shows the first
 * few of each group, and more of one at the request of a user. Of a group that starts folded no record is read before a
 * user opens it.
 */
#[ReadsWholeTable('a list page groups and searches every record it lists')]
final readonly class GroupedListReader
{
    /**
     * The most records a list shows whole.
     */
    private const int SHORT_LIST_LIMIT = 50;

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

    /**
     * How many groups a long list without sections shows first.
     */
    private const int GROUPS_OF_LIST = 100;

    /**
     * The key all groups of a list without sections stand under.
     */
    private const string WHOLE_LIST = 'whole-list';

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
     * @param  Option<StatusSectionReader>  $sections  none for a page without sections
     * @param  Option<ChosenOwnerGroup>  $chosen  the group of owners the filter leaves, when one is chosen
     * @return GroupedListResult<TRecord&Model>
     */
    public function read(
        ListSource $source,
        string $ownerColumn,
        Closure $filter,
        Option $sections = new None(),
        Option $chosen = new None(),
    ): GroupedListResult {
        $columns = self::columnsOf($ownerColumn, $sections);
        $tallies = $source->tallies($columns, $filter);
        $total = array_sum(array_column($tallies, 'total'));

        $owners = $this->ownerGroups->groupsOf(array_map(OwnerGroupReader::ownerOf(...), $tallies));
        $all = self::groupsOf($tallies, self::groupOfEachOwner($owners, $chosen), $sections);
        $shown = $this->shownOf($all, $total);
        $startsFolded = $total > self::SHORT_LIST_LIMIT && $sections->isEmpty() && $chosen->isEmpty();
        $folded = $this->folded($startsFolded, $shown);
        $sizes = $this->sizesOf($shown, $total, $folded);
        $records = array_values($source->firstOfEach(self::sliceTableOf($columns, $shown, $sizes), $filter));
        $hiddenGroupCount = $this->hiddenGroups($all, $shown, $sections);

        return new GroupedListResult($total, $records)
            ->withSections(self::sectionsOf($tallies, $all, $shown, $sections))
            ->withGroups($this->groupDataOf($shown, $sizes, $folded, $records, $chosen))
            ->hidingGroups($hiddenGroupCount)
            ->withOwnerNames($this->ownerNamesOf($shown, $records, $ownerColumn, $owners))
            ->withSharings($this->sharingsOf($records));
    }

    /**
     * The columns the records are counted by: whose they are, and before that the status that gives their section.
     *
     * @param  literal-string  $ownerColumn
     * @param  Option<StatusSectionReader>  $sections
     * @return non-empty-list<literal-string>
     */
    private static function columnsOf(string $ownerColumn, Option $sections = new None()): array
    {
        if ($sections->isEmpty()) {
            return [$ownerColumn];
        }

        return [StatusSectionReader::COLUMN, $ownerColumn];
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
     * @param  Option<StatusSectionReader>  $sections
     * @return list<OwnerGroupTally>
     */
    private static function groupsOf(array $tallies, array $owners, Option $sections = new None()): array
    {
        $tallied = [];
        $sectionByKey = [];

        foreach ($tallies as $tally) {
            $status = (string) $tally->values[0];

            $section = $sections->map(static fn (StatusSectionReader $all): string => $all->keyOf($status));
            $group = $owners[OwnerGroupReader::ownerOf($tally)];
            $key = $section->getOrElse(self::WHOLE_LIST);

            $sectionByKey[$key] = $section;

            $tallied[$key][$group->key]['group'] ??= $group;
            $tallied[$key][$group->key]['tallies'][] = $tally;
        }

        $groups = [];

        $order = $sections
            ->map(static fn (StatusSectionReader $all): array => $all->keys())
            ->getOrElse([self::WHOLE_LIST]);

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
     * The groups the list shows: every one of a short list, and of a long one the first of the list or of each section
     * until a user opens all of them.
     *
     * @param  list<OwnerGroupTally>  $groups
     * @param  int  $total  how many records the list holds
     * @return list<OwnerGroupTally>
     */
    private function shownOf(array $groups, int $total): array
    {
        if ($total <= self::SHORT_LIST_LIMIT) {
            return $groups;
        }

        $shown = [];

        foreach (new Collection($groups)->groupBy(self::sectionKeyOf(...)) as $key => $ofSection) {
            array_push($shown, ...$ofSection->take($this->groupLimitOf((string) $key, $ofSection->count())));
        }

        return $shown;
    }

    /**
     * How many of the groups under the key a long list shows.
     */
    private function groupLimitOf(string $key, int $groupCount): int
    {
        if ($this->request->pageCountOf($key) > 1) {
            return $groupCount;
        }

        if ($key === self::WHOLE_LIST) {
            return self::GROUPS_OF_LIST;
        }

        return self::GROUPS_OF_SECTION;
    }

    /**
     * The key of the section the group stands in.
     */
    private static function sectionKeyOf(OwnerGroupTally $group): string
    {
        return $group->section->getOrElse(self::WHOLE_LIST);
    }

    /**
     * The places of the groups that start folded: all but the first chats, and none when there is no chat, as a list with
     * everything folded shows nothing.
     *
     * @param  list<OwnerGroupTally>  $groups
     * @return list<int>
     */
    private static function foldedAmong(array $groups): array
    {
        $chats = array_keys(array_filter($groups, static fn (OwnerGroupTally $group): bool => $group->isChat()));

        if ($chats === []) {
            return [];
        }

        return array_values(array_diff(array_keys($groups), array_slice($chats, 0, self::OPEN_CHATS)));
    }

    /**
     * How many records the list shows of each group at most: all of a short list, and none of a folded group nobody
     * opened.
     *
     * @param  list<OwnerGroupTally>  $groups
     * @param  int  $total  how many records the list holds
     * @param  list<int>  $folded  the places of those that start folded
     * @return list<int>
     */
    private function sizesOf(array $groups, int $total, array $folded): array
    {
        $sizes = [];

        foreach ($groups as $position => $group) {
            $pages = $this->request->pageCountOf($group->key()) - (int) in_array($position, $folded, true);
            $size = $pages === 0 ? 0 : self::FIRST_SIZE + self::NEXT_SIZE * ($pages - 1);

            $sizes[] = $total <= self::SHORT_LIST_LIMIT ? $total : $size;
        }

        return $sizes;
    }

    /**
     * The groups as the page draws them. A chosen chat needs no head within a section, as the page says which one it is.
     *
     * @param  list<OwnerGroupTally>  $groups
     * @param  list<int>  $sizes  how many records of each the list shows at most
     * @param  list<int>  $folded  the places of those that start folded
     * @param  list<list<Model>>  $records  those of each group
     * @param  Option<ChosenOwnerGroup>  $chosen
     * @return list<ListGroupData>
     */
    private function groupDataOf(
        array $groups,
        array $sizes,
        array $folded,
        array $records,
        Option $chosen = new None(),
    ): array {
        $data = [];

        foreach ($groups as $position => $tally) {
            $isChosen = $chosen->isDefined() && ! $tally->group->isShared();
            $group = $this->withWayToIt($tally, $chosen);
            $handOver = self::handOverOf($tally, $records[$position]);

            $data[] = ListGroupData::of(
                $group,
                size: $sizes[$position],
                isFolded: in_array($position, $folded, true),
                hasHead: ! $isChosen || $tally->section->isEmpty(),
                handOver: $handOver,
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
        if ($records === [] || ! $records[0] instanceof TransferableRecord) {
            return None::create();
        }

        $type = $records[0]->getMorphClass();

        return $tally->group->agent->filter(static fn (): bool => $tally->group->isGone)->map(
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
     * @param  non-empty-list<literal-string>  $columns
     * @param  list<OwnerGroupTally>  $groups
     * @param  list<int>  $sizes  how many records of each the list shows at most
     * @return GroupSliceTable
     */
    private static function sliceTableOf(array $columns, array $groups, array $sizes): GroupSliceTable
    {
        $slices = [];

        foreach ($groups as $position => $group) {
            foreach ($group->values() as $values) {
                $slices[] = new GroupSlice($position, $sizes[$position], $values);
            }
        }

        return new GroupSliceTable($columns, $slices);
    }

    /**
     * The sections with how many records each holds and how many of its groups are left out.
     *
     * @param  list<RecordTally>  $tallies
     * @param  list<OwnerGroupTally>  $all
     * @param  list<OwnerGroupTally>  $shown
     * @param  Option<StatusSectionReader>  $sections
     * @return list<ListSectionData>
     */
    private static function sectionsOf(
        array $tallies,
        array $all,
        array $shown,
        Option $sections = new None(),
    ): array {
        $data = [];

        foreach ($sections as $byStatus) {
            foreach ($byStatus->sectionsOf($tallies) as $section) {
                $hiddenCount = self::countIn($section->key, $all) - self::countIn($section->key, $shown);

                $data[] = $section->hidingGroups($hiddenCount);
            }
        }

        return $data;
    }

    /**
     * How many of the groups stand in the section.
     *
     * @param  string  $key
     * @param  list<OwnerGroupTally>  $groups
     * @return int
     */
    private static function countIn(string $key, array $groups): int
    {
        $inSection = array_filter(
            $groups,
            static fn (OwnerGroupTally $group): bool => self::sectionKeyOf($group) === $key,
        );

        return count($inSection);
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
            if ($tally->group->isShared()) {
                $chatNames += self::chatNamesOf($records[$position], $ownerColumn, $owners);
            }
        }

        return $chatNames + $this->namesOf($ownerIds);
    }

    /**
     * The name of the owner of each record, by the id of the record; You for the viewer.
     *
     * @param  array<string, string>  $ownerIds  by the id of the record
     * @return array<string, string>
     */
    private function namesOf(array $ownerIds): array
    {
        $viewerId = $this->viewer->actor()->actorId();
        $names = $this->names->namesOf(array_values(array_unique($ownerIds)));
        $nameOfEach = [];

        if (array_key_exists($viewerId, $names)) {
            $names[$viewerId] = __('core.list.owner_groups.you');
        }

        foreach ($ownerIds as $recordId => $ownerId) {
            foreach (Option::fromArraysValue($names, $ownerId) as $name) {
                $nameOfEach[$recordId] = $name;
            }
        }

        return $nameOfEach;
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

            foreach ($group->chatName() as $chatName) {
                $names[$record->getKey()] = $chatName;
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

    /**
     * Which of the shown groups start folded.
     *
     * @param  bool  $startsFolded
     * @param  list<OwnerGroupTally>  $shown
     * @return list<int>
     */
    private function folded(bool $startsFolded, array $shown): array
    {
        if (! $startsFolded) {
            return [];
        }

        return self::foldedAmong($shown);
    }

    /**
     * How many groups are not shown.
     *
     * @param  array<array-key, mixed>  $all
     * @param  array<array-key, mixed>  $shown
     * @param  Option<mixed>  $sections
     * @return int
     */
    private function hiddenGroups(array $all, array $shown, Option $sections = new None()): int
    {
        if (! $sections->isEmpty()) {
            return 0;
        }

        return count($all) - count($shown);
    }
}
