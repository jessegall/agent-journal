<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Domains\Contracts\ListSource;
use App\Engine\Domains\RecordTally;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Data\ListPageItemData;
use App\Http\Data\ReaderLineData;
use App\Http\Data\ReaderSectionData;
use App\Http\Dto\ChosenOwnerGroup;
use App\Http\Dto\OwnerGroup;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Reads what the landing page of a list says about records that stand under chats.
 */
final readonly class OwnerLandingReader
{
    /**
     * How many of the records changed last it shows.
     */
    private const int LAST_CHANGED = 4;

    public function __construct(private OwnerGroupReader $ownerGroups) {}

    /**
     * How many records stand in the chosen group, and how many more are shared with its agent.
     *
     * @param  ChosenOwnerGroup  $chosen
     * @param  ListSource<covariant object>  $source
     * @param  literal-string  $ownerColumn
     * @param  Closure(Builder<covariant Model>): void  $filter
     * @return string
     */
    public function lineOfChosen(
        ChosenOwnerGroup $chosen,
        ListSource $source,
        string $ownerColumn,
        Closure $filter,
    ): string {
        $tallies = $source->tallies([$ownerColumn], $filter);
        $total = array_sum(array_column($tallies, 'total'));
        $groupTotal = self::totalInGroup($chosen, $tallies);
        $sharedTotal = $total - $groupTotal;
        $words = [self::countIn($chosen->group, $groupTotal)];

        if ($sharedTotal > 0) {
            $words[] = __('core.list.owner_landing.shared', ['count' => $sharedTotal]);
        }

        return implode(' · ', $words);
    }

    /**
     * How many of the counted records stand in the chosen group itself.
     *
     * @param  ChosenOwnerGroup  $chosen
     * @param  list<RecordTally>  $tallies
     * @return int
     */
    private static function totalInGroup(ChosenOwnerGroup $chosen, array $tallies): int
    {
        $inGroup = array_filter(
            $tallies,
            static fn (RecordTally $tally): bool => $chosen
                ->groupOf(OwnerGroupReader::ownerOf($tally))
                ->equals($chosen->group),
        );

        return array_sum(array_column($inGroup, 'total'));
    }

    /**
     * How many records stand in the group, in words.
     */
    private static function countIn(OwnerGroup $group, int $total): string
    {
        $values = [
            'count' => $total,
            'label' => $group->label,
        ];

        if ($group->isChat()) {
            return __('core.list.owner_landing.in_chat', $values);
        }

        return __('core.list.owner_landing.in_group', $values);
    }

    /**
     * The records changed last, each with the chat it stands under and a link to it.
     *
     * @template TRecord of object
     *
     * @param  ListSource<TRecord>  $source
     * @param  literal-string  $ownerColumn
     * @param  Closure(Builder<covariant Model>): void  $filter
     * @param  Closure(list<TRecord>): list<ListPageItemData>  $itemsOf
     * @return ReaderSectionData
     */
    public function lastChanged(
        ListSource $source,
        string $ownerColumn,
        Closure $filter,
        Closure $itemsOf,
    ): ReaderSectionData {
        $records = self::lastChangedOf($source, $filter);
        $items = $itemsOf($records);
        $chatNames = $this->chatNamesOf($records, $ownerColumn);
        $lines = array_map(self::lineOf(...), $items, $chatNames);

        return ReaderSectionData::from([
            'title' => __('core.list.owner_landing.last_changed'),
            'lines' => $lines,
        ]);
    }

    /**
     * The records changed last.
     *
     * @template TRecord of object
     *
     * @param  ListSource<TRecord>  $source
     * @param  Closure(Builder<covariant Model>): void  $filter
     * @return list<TRecord&Model>
     */
    private static function lastChangedOf(ListSource $source, Closure $filter): array
    {
        $page = $source->paginate(self::LAST_CHANGED, static function (Builder $query) use ($filter): void {
            $filter($query);

            $query->reorder()->latest('updated_at')->latest('id');
        });

        $records = [];

        foreach ($page->items() as $record) {
            if ($record instanceof Model) {
                $records[] = $record;
            }
        }

        return $records;
    }

    /**
     * The chat each record stands under, in the order of the records; none for one that stands under no chat.
     *
     * @param  list<Model>  $records
     * @param  string  $ownerColumn
     * @return list<Option<string>>
     */
    private function chatNamesOf(array $records, string $ownerColumn): array
    {
        $ownerIds = array_map(
            static fn (Model $record): string => $record->getRawOriginal($ownerColumn) ?? OwnerGroupReader::NOBODY,
            $records,
        );

        $groups = $this->ownerGroups->groupsOf($ownerIds);

        return array_map(static fn (string $ownerId): Option => $groups[$ownerId]->chatName(), $ownerIds);
    }

    /**
     * The record as a line that opens it when it has an address, with its chat before what stands under its name in the
     * list.
     *
     * @param  ListPageItemData  $item
     * @param  Option<string>  $chatName
     * @return ReaderLineData
     */
    private static function lineOf(ListPageItemData $item, Option $chatName = new None()): ReaderLineData
    {
        $words = implode(' · ', [...$chatName, ...$item->line]);

        return $item->href
            ->map(ReaderLineData::linkingTo($item->label, $words, ?))
            ->getOrElse(ReaderLineData::withLineUnder($item->label, $words));
    }
}
