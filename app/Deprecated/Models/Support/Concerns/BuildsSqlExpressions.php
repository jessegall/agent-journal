<?php

declare(strict_types=1);

namespace App\Deprecated\Models\Support\Concerns;

/**
 * The parts of a query that Eloquent has no words for, each named for what it adds: counts, a row's place in its
 * group, measures of a text column, orders by a chosen value first, and the conditions built on them.
 *
 * @deprecated
 */
trait BuildsSqlExpressions
{
    /**
     * Adds each row's place in its group, counted from 1 in the order given.
     *
     * @param  array<string, 'asc'|'desc'>  $order  each column with its direction
     */
    public function selectPositionInGroup(string $alias, string $partitionBy, array $order): static
    {
        $orderings = [];

        foreach ($order as $column => $direction) {
            $orderings[] = "{$column} {$direction}";
        }

        $orderBy = implode(', ', $orderings);

        return $this->selectRaw("row_number() over (partition by {$partitionBy} order by {$orderBy}) as {$alias}");
    }

    /**
     * Adds the number of rows of each group.
     */
    public function selectCount(string $alias): static
    {
        return $this->selectRaw("count(*) as {$alias}");
    }

    /**
     * Adds the highest value of the column in each group.
     */
    public function selectMax(string $column, string $alias): static
    {
        return $this->selectRaw("max({$column}) as {$alias}");
    }

    /**
     * Adds the number of bytes the text column holds.
     */
    public function selectByteLength(string $column, string $alias): static
    {
        return $this->selectRaw("octet_length({$column}) as {$alias}");
    }

    /**
     * Adds the number of characters the text column holds.
     */
    public function selectLength(string $column, string $alias): static
    {
        return $this->selectRaw("length({$column}) as {$alias}");
    }

    /**
     * Adds the part of the text column that starts at the character given, counted from 1.
     */
    public function selectSubstring(string $column, int $start, int $characters, string $alias): static
    {
        return $this->selectRaw("substr({$column}, ?, ?) as {$alias}", [$start, $characters]);
    }

    /**
     * Adds how many line breaks the text column holds before the character given.
     */
    public function selectLineBreaksBefore(string $column, int $characters, string $alias): static
    {
        $before = "substr({$column}, 1, ?)";

        return $this->selectRaw(
            "length({$before}) - length(replace({$before}, chr(10), '')) as {$alias}",
            [$characters, $characters],
        );
    }

    /**
     * Adds the same value to every row.
     */
    public function selectValue(string|null $value, string $alias): static
    {
        if ($value === null) {
            return $this->selectRaw("null as {$alias}");
        }

        return $this->selectRaw("? as {$alias}", [$value]);
    }

    /**
     * Keeps the groups of exactly this many rows.
     */
    public function havingCount(int $count): static
    {
        return $this->havingRaw('count(*) = ?', [$count]);
    }

    /**
     * Keeps the groups in which exactly this many rows hold one of the column values given.
     *
     * @param  list<array<string, string>>  $matches  each a set of columns and the values a row holds in them
     */
    public function havingMatchCount(array $matches, int $count): static
    {
        $conditions = [];
        $bindings = [];

        foreach ($matches as $match) {
            $conditions[] = self::conditionOf($match);
            $values = array_values($match);
            array_push($bindings, ...$values);
        }

        $anyMatch = implode(' or ', $conditions);

        return $this->havingRaw("sum(case when {$anyMatch} then 1 else 0 end) = ?", [...$bindings, $count]);
    }

    /**
     * The condition that a row holds each of the match's columns at a bound value.
     *
     * @param  array<string, string>  $match
     */
    private static function conditionOf(array $match): string
    {
        $matchedColumns = array_keys($match);
        $columns = array_map(static fn (string $column) => "{$column} = ?", $matchedColumns);
        $condition = implode(' and ', $columns);

        return "({$condition})";
    }

    /**
     * Keeps the rows whose columns add up to more than the value.
     *
     * @param  list<string>  $columns
     */
    public function whereSumAbove(array $columns, int $value): static
    {
        $quoted = array_map(static fn (string $column) => "\"{$column}\"", $columns);
        $sum = implode(' + ', $quoted);

        return $this->whereRaw("{$sum} > ?", [$value]);
    }

    /**
     * Keeps the rows whose column holds the hex SHA-256 of the prefix, the other column and the suffix, joined.
     */
    public function whereSha256Of(string $column, string $prefix, string $source, string $suffix): static
    {
        return $this->whereRaw(
            "{$column} = encode(sha256(convert_to(concat(?::text, {$source}, ?::text), 'UTF8')), 'hex')",
            [$prefix, $suffix],
        );
    }

    /**
     * Orders the rows that hold the value in the column first.
     */
    public function orderFirstWhere(string $column, string $value): static
    {
        return $this->orderByRaw("case when {$column} = ? then 0 else 1 end", [$value]);
    }

    /**
     * Orders the rows by the position their column's value has in the list.
     *
     * @param  list<string>  $values
     */
    public function orderByListPosition(string $column, array $values): static
    {
        $caseCount = count($values);
        $caseClauses = array_fill(0, $caseCount, 'when ? then cast(? as integer)');
        $cases = implode(' ', $caseClauses);
        $bindings = [];

        foreach ($values as $position => $value) {
            array_push($bindings, $value, $position);
        }

        return $this->orderByRaw("case {$column} {$cases} end", $bindings);
    }

    /**
     * Orders by the column, highest first, the rows without a value last.
     */
    public function orderByDescNullsLast(string $column): static
    {
        return $this->orderByRaw("{$column} desc nulls last");
    }

    /**
     * Keeps the rows whose column holds the highest value among the rows of their group with a value in it.
     */
    public function whereHighestInGroup(string $column, string $groupColumn): static
    {
        $table = $this->getModel()->getTable();

        return $this->whereRaw(
            "{$column} = (select max(others.{$column}) from {$table} as others"
            ." where others.{$groupColumn} = {$table}.{$groupColumn} and others.{$column} is not null)",
        );
    }
}
