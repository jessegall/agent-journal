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
     * How many bytes one step takes in a run.
     */
    private const int STEP_BYTES = 4;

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
            foreach (self::candidatesFor($runs[$index], $holders, $shape['least'], $runCounts[$index]) as $alike) {
                // The earlier shape of a pair compared the two already.
                if ($alike <= $index) {
                    continue;
                }

                $least = max($shape['least'], $shapes[$alike]['least']);
                $most = max($runCounts[$index], $runCounts[$alike]);

                if (min($runCounts[$index], $runCounts[$alike]) / $most < $least) {
                    continue;
                }

                if (self::sharedCountOf($runs[$index], $runs[$alike], $holders) / $most >= $least) {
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
     * The groups of alike shapes that hold one of the wanted shapes. It keeps the runs of those, and of the ones found to
     * be alike with them, in memory, never the runs of all shapes.
     *
     * @param  list<Shape>  $shapes
     * @param  list<int>  $wanted  the places of the wanted shapes
     * @return list<list<Shape>>
     */
    public static function groupsHolding(array $shapes, array $wanted): array
    {
        $reached = array_fill_keys($wanted, true);
        $groups = [];

        for ($frontier = $wanted; $frontier !== [];) {
            $found = [];

            foreach (self::alikePairsOf($shapes, $frontier) as [$one, $other]) {
                $groups = self::joined($groups, $one, $other);

                if (! isset($reached[$other])) {
                    $reached[$other] = true;
                    $found[] = $other;
                }
            }

            $frontier = $found;
        }

        return array_map(
            static fn (array $group): array => array_map(static fn (int $index): array => $shapes[$index], $group),
            $groups,
        );
    }

    /**
     * Each pair of a shape of the frontier and a shape alike with it, going over all shapes twice: once to count which of
     * its runs stand in too much code, once to compare.
     *
     * @param  list<Shape>  $shapes
     * @param  list<int>  $frontier
     * @return list<array{int, int}>
     */
    private static function alikePairsOf(array $shapes, array $frontier): array
    {
        $index = [];

        foreach ($frontier as $place) {
            foreach (self::runsOf($shapes[$place]) as $run => $count) {
                $index[$run][$place] = $count;
            }
        }

        $holderCounts = [];
        $runCounts = [];

        foreach ($shapes as $place => $shape) {
            $runs = self::runsOf($shape);
            $runCounts[$place] = array_sum($runs);

            foreach (array_intersect_key($runs, $index) as $run => $count) {
                $holderCounts[$run] = ($holderCounts[$run] ?? 0) + 1;
            }
        }

        $pairs = [];

        foreach ($shapes as $place => $shape) {
            $shared = [];

            foreach (self::runsOf($shape) as $run => $count) {
                if (! isset($index[$run]) || $holderCounts[$run] > self::COMMON_RUN_LIMIT) {
                    continue;
                }

                foreach ($index[$run] as $other => $otherCount) {
                    $shared[$other] = ($shared[$other] ?? 0) + min($count, $otherCount);
                }
            }

            unset($shared[$place]);

            foreach ($shared as $other => $sharedCount) {
                $least = max($shape['least'], $shapes[$other]['least']);
                $most = max($runCounts[$place], $runCounts[$other]);

                if (min($runCounts[$place], $runCounts[$other]) / $most >= $least && $sharedCount / $most >= $least) {
                    $pairs[] = [$other, $place];
                }
            }
        }

        return $pairs;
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
     * Each run of steps in the shape, with how often it stands there. A run is the bytes of its steps.
     *
     * @param  Shape  $shape
     * @return array<string, int>
     */
    private static function runsOf(array $shape): array
    {
        $bytes = pack('N*', ...$shape['steps']);
        $lastStart = strlen($bytes) - self::RUN_LENGTH * self::STEP_BYTES;
        $runs = [];

        for ($start = 0; $start <= $lastStart; $start += self::STEP_BYTES) {
            $run = substr($bytes, $start, self::RUN_LENGTH * self::STEP_BYTES);

            $runs[$run] = ($runs[$run] ?? 0) + 1;
        }

        return $runs;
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
            foreach ($counts as $run => $count) {
                $holders[$run][] = $index;
            }
        }

        return array_filter($holders, static fn (array $indexes): bool => count($indexes) <= self::COMMON_RUN_LIMIT);
    }

    /**
     * The shapes that may share enough with this one: those that hold one of its rarest runs. All its other runs
     * together are fewer than two alike shapes have in common, so a shape without a rare one is never alike.
     *
     * @param  array<string, int>  $runs
     * @param  array<string, list<int>>  $holders
     * @param  float  $least
     * @param  int  $runCount
     * @return list<int>
     */
    private static function candidatesFor(array $runs, array $holders, float $least, int $runCount): array
    {
        $holderCounts = [];
        $remaining = 0;
        $candidates = [];

        foreach ($runs as $run => $count) {
            if (isset($holders[$run])) {
                $holderCounts[$run] = count($holders[$run]);
                $remaining += $count;
            }
        }

        asort($holderCounts);

        foreach (array_keys($holderCounts) as $run) {
            if ($remaining / $runCount < $least) {
                break;
            }

            foreach ($holders[$run] as $holder) {
                $candidates[$holder] = true;
            }

            $remaining -= $runs[$run];
        }

        return array_keys($candidates);
    }

    /**
     * How many runs two shapes share, those left out that stand in too much code.
     *
     * @param  array<string, int>  $first
     * @param  array<string, int>  $second
     * @param  array<string, list<int>>  $holders
     * @return int
     */
    private static function sharedCountOf(array $first, array $second, array $holders): int
    {
        $shared = 0;

        foreach ($first as $run => $count) {
            if (isset($second[$run], $holders[$run])) {
                $shared += min($count, $second[$run]);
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
