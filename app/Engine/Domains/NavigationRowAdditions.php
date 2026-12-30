<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;
use App\Engine\Options\Some;

/**
 * What is added to the rows of one source: rows above them, rows under each and a number behind each.
 */
final class NavigationRowAdditions extends JournalDto
{
    /**
     * @param  list<NavigationRow>  $above  the rows that stand before those of the source
     * @param  array<int, list<NavigationRow>>  $under  the rows under a row, by the place of that row
     * @param  array<int, int>  $counts  what is added to the number of a row, by the place of that row
     */
    public function __construct(
        public readonly array $above = [],
        public readonly array $under = [],
        public readonly array $counts = [],
    ) {}

    /**
     * These additions and then the other ones.
     */
    public function and(self $other): self
    {
        $under = $this->under;
        $counts = $this->counts;

        foreach ($other->under as $place => $rows) {
            $under[$place] = [...$under[$place] ?? [], ...$rows];
        }

        foreach ($other->counts as $place => $count) {
            $counts[$place] = ($counts[$place] ?? 0) + $count;
        }

        return new self([...$this->above, ...$other->above], $under, $counts);
    }

    /**
     * The rows with all of it added.
     *
     * @param  list<NavigationRow>  $rows  those of the source
     * @return list<NavigationRow>
     */
    public function appliedTo(array $rows): array
    {
        return [...$this->above, ...array_map($this->rowAt(...), array_keys($rows), $rows)];
    }

    /**
     * The row of the source at the place, with what is added under and behind it.
     */
    private function rowAt(int $place, NavigationRow $row): NavigationRow
    {
        $added = $this->counts[$place] ?? 0;

        return new NavigationRow(
            $row->label,
            $row->icon,
            $row->routeName,
            $row->parameters,
            $this->countWith($added, $row),
            [...$row->rows, ...$this->under[$place] ?? []],
            $row->mark,
            $row->hint,
        );
    }

    /**
     * The count of the row with what was added.
     *
     * @param  int  $added
     * @param  NavigationRow  $row
     * @return Option<int>
     */
    private function countWith(int $added, NavigationRow $row): Option
    {
        if ($added === 0) {
            return $row->count;
        }

        return new Some($added + $row->count->getOrElse(0));
    }
}
