<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Domains\Contracts\ListSource;
use App\Engine\Options\Option;
use App\Http\Data\ListPageItemData;
use App\Http\Data\ReaderLineData;
use App\Http\Data\ReaderSectionData;
use App\Http\Dto\ChosenOwnerGroup;
use App\Http\Dto\OwnerGroup;
use App\Http\Enums\OwnerGroupRank;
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
        $groupTotal = 0;
        $sharedTotal = 0;

        foreach ($source->tallies([$ownerColumn], $filter) as $tally) {
            if ($chosen->groupOf(OwnerGroupReader::ownerOf($tally)) === $chosen->group) {
                $groupTotal += $tally->total;

                continue;
            }

            $sharedTotal += $tally->total;
        }

        $words = [self::countIn($chosen->group, $groupTotal)];

        if ($sharedTotal > 0) {
            $words[] = __('core.list.owner_landing.shared', ['count' => $sharedTotal]);
        }

        return implode(' · ', $words);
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

        if ($group->rank === OwnerGroupRank::Chat) {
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

        $chatNames = $this->chatNamesOf($records, $ownerColumn);

        $lines = array_map(
            static fn (ListPageItemData $item, string $chatName): ReaderLineData => self::lineOf($item, $chatName),
            $itemsOf($records),
            $chatNames,
        );

        return ReaderSectionData::from([
            'title' => __('core.list.owner_landing.last_changed'),
            'lines' => $lines,
        ]);
    }

    /**
     * The chat each record stands under, in the order of the records; blank for one that stands under none.
     *
     * @param  list<Model>  $records
     * @param  string  $ownerColumn
     * @return list<string>
     */
    private function chatNamesOf(array $records, string $ownerColumn): array
    {
        $ownerIds = array_map(
            static fn (Model $record): string => $record->getRawOriginal($ownerColumn) ?? OwnerGroupReader::NOBODY,
            $records,
        );

        $groups = $this->ownerGroups->groupsOf($ownerIds);

        return array_map(static fn (string $ownerId): string => self::chatNameOf($groups[$ownerId]), $ownerIds);
    }

    /**
     * The name of the chat; blank for a group that is none.
     */
    private static function chatNameOf(OwnerGroup $group): string
    {
        if ($group->rank === OwnerGroupRank::Chat) {
            return $group->label;
        }

        return '';
    }

    /**
     * The record as a line that opens it, with its chat before what stands under its name in the list.
     */
    private static function lineOf(ListPageItemData $item, string $chatName): ReaderLineData
    {
        $words = [...Option::fromValue($chatName), ...$item->line];

        return ReaderLineData::linkingTo($item->label, implode(' · ', $words), $item->href->getOrElse(''));
    }
}
