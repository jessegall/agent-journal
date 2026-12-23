<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use Tests\Support\ScanCache\NodeIndex;

/**
 * Finds code of nearly the same shape: the same statements and calls in the same order, with the names, values and classes
 * in it left out.
 *
 * @phpstan-type Shape array{name: string, location: string, least: float, steps: list<int>}
 */
final readonly class AlikeCodeFinder
{
    /**
     * How many steps in a row are compared at once, so the order of the code counts.
     */
    private const int RUN_LENGTH = 4;

    /**
     * A run that stands in more code than this says nothing about any two of them.
     */
    private const int COMMON_RUN_LIMIT = 400;

    /**
     * The steps of the code in their order: what each node is, and for a call the name of what it calls.
     *
     * @param  Node|array<array-key, mixed>  $code
     * @return list<int>
     */
    public static function stepsOf(Node|array $code): array
    {
        $nodes = NodeIndex::find(
            $code,
            static fn (Node $node): bool => ! $node instanceof Name && ! $node instanceof Identifier,
        );

        return array_map(static fn (Node $node): int => crc32($node->getType().self::calledNameOf($node)), $nodes);
    }

    /**
     * The shapes that are alike, as groups: each shares enough with another one of its group.
     *
     * @param  list<Shape>  $shapes
     * @return list<list<Shape>>
     */
    public static function groupsOf(array $shapes): array
    {
        $runs = array_map(self::runsOf(...), $shapes);
        $runCounts = array_map(array_sum(...), $runs);
        $holders = self::holdersOf($runs);
        $groups = [];

        foreach ($shapes as $index => $shape) {
            foreach (self::sharedRunsOf($index, $runs, $holders) as $alike => $count) {
                $share = $count / max($runCounts[$index], $runCounts[$alike]);

                if ($share >= max($shape['least'], $shapes[$alike]['least'])) {
                    $groups = self::joined($groups, $index, $alike);
                }
            }
        }

        return array_map(
            static fn (array $group): array => array_map(static fn (int $index): array => $shapes[$index], $group),
            $groups,
        );
    }

    /**
     * The name of what the node calls; empty for a node that is no call by name.
     */
    private static function calledNameOf(Node $node): string
    {
        $isCall = $node instanceof MethodCall || $node instanceof StaticCall || $node instanceof FuncCall;
        $name = $isCall ? $node->name : null;

        if ($name instanceof Identifier || $name instanceof Name) {
            return $name->toString();
        }

        return '';
    }

    /**
     * Each run of steps in the shape, with how often it stands there.
     *
     * @param  Shape  $shape
     * @return array<string, int>
     */
    private static function runsOf(array $shape): array
    {
        $runs = [];
        $runCount = count($shape['steps']) - self::RUN_LENGTH + 1;

        for ($start = 0; $start < $runCount; $start++) {
            $runs[] = implode(',', array_slice($shape['steps'], $start, self::RUN_LENGTH));
        }

        return array_count_values($runs);
    }

    /**
     * The shapes that hold each run, by their index.
     *
     * @param  array<int, array<string, int>>  $runs
     * @return array<string, list<int>>
     */
    private static function holdersOf(array $runs): array
    {
        $holders = [];

        foreach ($runs as $index => $counts) {
            foreach (array_keys($counts) as $run) {
                $holders[$run][] = $index;
            }
        }

        return array_filter($holders, static fn (array $indexes): bool => count($indexes) <= self::COMMON_RUN_LIMIT);
    }

    /**
     * How many runs the shape shares with each shape after it.
     *
     * @param  int  $index
     * @param  array<int, array<string, int>>  $runs
     * @param  array<string, list<int>>  $holders
     * @return array<int, int>
     */
    private static function sharedRunsOf(int $index, array $runs, array $holders): array
    {
        $shared = [];

        foreach ($runs[$index] as $run => $count) {
            foreach ($holders[$run] ?? [] as $holder) {
                if ($holder > $index) {
                    $shared[$holder] = ($shared[$holder] ?? 0) + min($count, $runs[$holder][$run]);
                }
            }
        }

        return $shared;
    }

    /**
     * The groups with the two shapes in one group.
     *
     * @param  list<list<int>>  $groups
     * @param  int  $one
     * @param  int  $alike
     * @return list<list<int>>
     */
    private static function joined(array $groups, int $one, int $alike): array
    {
        $members = [$one, $alike];

        $apart = [];

        foreach ($groups as $group) {
            if (array_intersect($group, $members) === []) {
                $apart[] = $group;
            } else {
                $members = [...$members, ...$group];
            }
        }

        $joined = array_values(array_unique($members));

        sort($joined);

        $apart[] = $joined;

        return $apart;
    }
}
