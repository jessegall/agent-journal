<?php

declare(strict_types=1);

namespace App\Engine\Domains\QueryPlans;

use App\Engine\Domains\QueryPlans\Enums\PlanFaultType;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Illuminate\Support\Str;

/**
 * Finds the nodes of a query plan that read a table without an index their condition can use. The plan is read as
 * EXPLAIN gives it in JSON, with the children of a node under its Plans.
 */
final class PlanFaults
{
    /**
     * The node types that read every row under them before they give the first, by the last word of their name.
     */
    private const array READS_ALL = ['Sort', 'Aggregate', 'Hash', 'Materialize', 'WindowAgg'];

    /**
     * The node types that give the rows of the one node under them, and read nothing themselves.
     */
    private const array PASSES_ON = ['Sort', 'Materialize'];

    /**
     * The names of the indexes the plan uses, each once.
     *
     * @param  array<string, mixed>  $plan  one node of the plan
     * @return list<string>
     */
    public static function indexNamesIn(array $plan): array
    {
        $names = (array) ($plan['Index Name'] ?? []);
        $children = $plan['Plans'] ?? [];

        foreach ($children as $child) {
            $names = [...$names, ...self::indexNamesIn($child)];
        }

        return array_values(array_unique($names));
    }

    /**
     * The names of the tables the plan reads, each once.
     *
     * @param  array<string, mixed>  $plan  one node of the plan
     * @return list<string>
     */
    public static function tableNamesIn(array $plan): array
    {
        $names = (array) ($plan['Relation Name'] ?? []);
        $children = $plan['Plans'] ?? [];

        foreach ($children as $child) {
            $names = [...$names, ...self::tableNamesIn($child)];
        }

        return array_values(array_unique($names));
    }

    /**
     * Gives the faults of the plan and of every node under it. An index that is not in the facts is not judged.
     *
     * @param  array<string, mixed>  $plan  one node of the plan
     * @param  array<string, IndexFact>  $indexes  the facts of the indexes the plan uses, by name
     * @param  bool  $isLimited  whether a limit above it ends the reading after the first rows
     * @return list<PlanFault>
     */
    public static function of(array $plan, array $indexes, bool $isLimited = false): array
    {
        $faults = [];

        $limitsChildren = match (true) {
            $plan['Node Type'] === 'Limit' => true,
            in_array(Str::afterLast($plan['Node Type'], ' '), self::READS_ALL, true) => false,
            default => $isLimited,
        };

        foreach (self::judge($plan, $indexes, $isLimited) as $fault) {
            $faults[] = $fault;
        }

        $children = $plan['Plans'] ?? [];

        foreach ($children as $child) {
            if (self::joinsRowsFound($plan, $child, $indexes)) {
                continue;
            }

            $faults = [...$faults, ...self::of($child, $indexes, $limitsChildren)];
        }

        return $faults;
    }

    /**
     * Whether the child is an index read in its order beside the rows a recursive query found so far, joined on its first
     * column. That index also finds the rows of one, which the database chooses by itself when it found few.
     *
     * @param  array<string, mixed>  $join  the node above the child
     * @param  array<string, mixed>  $child
     * @param  array<string, IndexFact>  $indexes
     * @return bool
     */
    private static function joinsRowsFound(array $join, array $child, array $indexes): bool
    {
        $source = self::sourceOf($child);

        $isRead = isset($source['Index Name'], $join['Merge Cond'], $indexes[$source['Index Name']]);

        if (! $isRead || ! array_any($join['Plans'], self::givesRowsFound(...))) {
            return false;
        }

        return $indexes[$source['Index Name']]->firstColumn
            ->filter(static fn (string $column): bool => self::conditionNames($join['Merge Cond'], $column))
            ->isDefined();
    }

    /**
     * Whether the node gives the rows a recursive query found so far, in any order.
     *
     * @param  array<string, mixed>  $node
     * @return bool
     */
    private static function givesRowsFound(array $node): bool
    {
        return self::sourceOf($node)['Node Type'] === 'WorkTable Scan';
    }

    /**
     * The node that reads the rows, below those that only sort or keep them.
     *
     * @param  array<string, mixed>  $node
     * @return array<string, mixed>
     */
    private static function sourceOf(array $node): array
    {
        if (in_array($node['Node Type'], self::PASSES_ON, true)) {
            return self::sourceOf($node['Plans'][0]);
        }

        return $node;
    }

    /**
     * The fault of this node alone, if it has one.
     *
     * @param  array<string, mixed>  $node
     * @param  array<string, IndexFact>  $indexes
     * @param  bool  $isLimited
     * @return Option<PlanFault>
     */
    private static function judge(array $node, array $indexes, bool $isLimited): Option
    {
        if (($node['Node Type'] ?? null) === 'Seq Scan') {
            $detail = Option::fromValue($node['Filter'] ?? null);

            return new Some(new PlanFault($node['Relation Name'], PlanFaultType::Sequential, $detail));
        }

        if (! isset($node['Index Name'])) {
            return new None();
        }

        $index = $indexes[$node['Index Name']] ?? null;

        // The first rows in the order of an index, with nothing left out of them, are read and no others.
        $readsFirstRowsOnly = $isLimited && ! isset($node['Index Cond']) && ! isset($node['Filter']);

        if ($index === null || $index->isPartial || $readsFirstRowsOnly) {
            return new None();
        }

        if (! isset($node['Index Cond'])) {
            // Rows asked for by a unique value are found by it once the table is larger than a few rows.
            if (self::asksByUniqueColumn($node['Filter'] ?? '', $index)) {
                return new None();
            }

            return new Some(new PlanFault(
                $index->table,
                PlanFaultType::WithoutCondition,
                Option::fromValue($node['Filter'] ?? null),
                new Some($node['Index Name']),
            ));
        }

        // In a small table the database takes any index; once it grows it takes the one that begins with the column.
        $hasFittingIndex = array_any(
            $index->otherFirstColumns,
            static fn (string $column): bool => self::conditionNames($node['Index Cond'], $column),
        );

        foreach ($index->firstColumn as $firstColumn) {
            if (! $hasFittingIndex && ! self::conditionNames($node['Index Cond'], $firstColumn)) {
                return new Some(new PlanFault(
                    $index->table,
                    PlanFaultType::SkipsFirstColumn,
                    new Some($node['Index Cond']),
                    new Some($node['Index Name']),
                ));
            }
        }

        return new None();
    }

    /**
     * Whether the filter compares a column that holds each value once with the values asked for.
     */
    private static function asksByUniqueColumn(string $filter, IndexFact $index): bool
    {
        return array_any(
            $index->uniqueColumns,
            static fn (string $column): bool => preg_match('/^\(+(?:\w+\.)?'.preg_quote($column, '/').' = /', $filter) === 1,
        );
    }

    /**
     * Whether the condition names the column, as a whole word.
     */
    private static function conditionNames(string $condition, string $column): bool
    {
        return preg_match('/\b'.preg_quote($column, '/').'\b/', $condition) === 1;
    }
}
