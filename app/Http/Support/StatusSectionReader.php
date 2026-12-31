<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Domains\Concerns\SortsByValue;
use App\Engine\Domains\RecordTally;
use App\Http\Data\ListItemGroupData;
use App\Http\Data\ListSectionData;
use App\Http\Pages\Contracts\ListedStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * The sections of a list page whose records have a status: one for each group the status gives.
 */
final readonly class StatusSectionReader
{
    use SortsByValue;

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
        $positions = [];

        foreach ($this->type::cases() as $status) {
            $positions[$status->value] = $status->group()->position;
        }

        self::sortByValue($query, self::COLUMN, $positions);
    }

    /**
     * The sections in their order, each with how many records it holds.
     *
     * @param  list<RecordTally>  $tallies  how many records there are, counted by their status first
     * @return list<ListSectionData>
     */
    public function sectionsOf(array $tallies): array
    {
        $sections = [];

        foreach ($this->groups() as $group) {
            $sections[] = ListSectionData::ofGroup($group, $this->totalIn($group->key, $tallies));
        }

        return $sections;
    }

    /**
     * The sections in their order, each with how often its key is among the given ones.
     *
     * @param  list<string>  $keys
     * @return list<ListSectionData>
     */
    public function sectionsHolding(array $keys): array
    {
        $totals = array_count_values($keys);
        $sections = [];

        foreach ($this->groups() as $group) {
            $sections[] = ListSectionData::ofGroup($group, $totals[$group->key] ?? 0);
        }

        return $sections;
    }

    /**
     * How many of the counted records stand in the section.
     *
     * @param  string  $key
     * @param  list<RecordTally>  $tallies
     * @return int
     */
    private function totalIn(string $key, array $tallies): int
    {
        $inSection = array_filter(
            $tallies,
            fn (RecordTally $tally): bool => $this->keyOf((string) $tally->values[0]) === $key,
        );

        return array_sum(array_column($inSection, 'total'));
    }

    /**
     * The keys of the sections in their order.
     *
     * @return list<string>
     */
    public function keys(): array
    {
        return array_column($this->groups(), 'key');
    }

    /**
     * The groups of the statuses in their order, each once.
     *
     * @return list<ListItemGroupData>
     */
    private function groups(): array
    {
        $groups = [];

        foreach ($this->type::cases() as $status) {
            $group = $status->group();

            $groups[$group->position] = $group;
        }

        ksort($groups);

        return array_values($groups);
    }

    /**
     * The key of the section the records of the status stand in.
     */
    public function keyOf(string $status): string
    {
        return $this->type::from($status)->group()->key;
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
