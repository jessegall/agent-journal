<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Http\Data\ListItemGroupData;
use App\Http\Data\ListSectionData;
use App\Http\Pages\Contracts\ListedStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * The sections of a list page whose records have a status: one for each group the status gives.
 */
final readonly class StatusSections
{
    /**
     * The column that holds the status of a record.
     */
    public const string COLUMN = 'status';

    /**
     * @param  class-string<ListedStatus>  $type
     */
    public function __construct(private string $type) {}

    /**
     * Puts the records in the order of their sections, and those of one section in the order the query had.
     *
     * @param  Builder<covariant Model>  $query
     */
    public function sort(Builder $query): void
    {
        $before = $query->getQuery()->clone();
        $statuses = $this->type::cases();
        $places = [];

        foreach ($statuses as $status) {
            array_push($places, $status->value, $status->group()->position);
        }

        $whens = str_repeat(' when ? then ?::int', count($statuses));

        $query->reorder()->orderByRaw("case status{$whens} end", $places);

        $sorted = $query->getQuery();

        $sorted->orders = [...$sorted->orders ?? [], ...$before->orders ?? []];

        $sorted->addBinding($before->getRawBindings()['order'], 'order');
    }

    /**
     * The sections in their order, each with how many records it holds.
     *
     * @param  array<string, int>  $totals  how many records there are of each status
     * @return list<ListSectionData>
     */
    public function sectionsOf(array $totals): array
    {
        $groups = [];
        $counts = [];

        foreach ($this->type::cases() as $status) {
            $group = $status->group();

            $groups[$group->position] = $group;

            $counts[$group->key] = ($counts[$group->key] ?? 0) + ($totals[$status->value] ?? 0);
        }

        ksort($groups);

        return array_map(
            static fn (ListItemGroupData $group): ListSectionData => ListSectionData::ofGroup(
                $group,
                $counts[$group->key],
            ),
            array_values($groups),
        );
    }

    /**
     * The status that names the section the record stands in.
     */
    public function sectionOf(Model $record): ListedStatus
    {
        $status = $this->type::from($record->getRawOriginal(self::COLUMN));

        return $this->type::from($status->group()->key);
    }
}
