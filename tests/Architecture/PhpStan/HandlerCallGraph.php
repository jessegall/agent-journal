<?php

declare(strict_types=1);

namespace Tests\Architecture\PhpStan;

/**
 * The calls between the code's method bodies, each hand run or hand publication among them, and the walk from a
 * handler to every one it reaches. A call of an interface or parent method reaches each body that implements it, and
 * the walk only follows methods from which some refused call is reachable.
 */
final readonly class HandlerCallGraph
{
    /**
     * @param  array<string, list<string>>  $edges  each method with the method bodies it calls
     * @param  array<string, list<HandlerRefusedReach>>  $refused  each method with the refused calls written in it
     * @param  array<string, true>  $leading  the methods from which a refused call is reachable
     * @param  list<string>  $roots
     */
    private function __construct(
        private array $edges,
        private array $refused,
        private array $leading,
        private array $roots,
    ) {}

    /**
     * @param  array<string, list<array{string, list<string>, string|null, int}>>  $calls
     * @param  array<string, list<array{string, list<string>, array<string, string>, list<string>}>>  $classes
     */
    public static function of(array $calls, array $classes, string $closedNamespace): self
    {
        $implementers = [];
        $bodies = [];
        $roots = [];

        foreach ($classes as $declared) {
            foreach ($declared as [$class, $ancestors, $classBodies, $classRoots]) {
                $bodies[$class] = $classBodies;
                array_push($roots, ...$classRoots);

                foreach ([$class, ...$ancestors] as $ancestor) {
                    $implementers[$ancestor][] = $class;
                }
            }
        }

        $edges = [];
        $refused = [];

        foreach ($calls as $file => $written) {
            foreach ($written as [$caller, $targets, $call, $line]) {
                // PHPStan walks a nullsafe call once more as a plain call, so one call is kept once.
                if ($call !== null) {
                    $refused[$caller]["{$file}:{$line}:{$call}"] = new HandlerRefusedReach($call, $file, $line, []);

                    continue;
                }

                foreach ($targets as $target) {
                    foreach (self::bodiesOf($target, $implementers, $bodies) as $body) {
                        if (! str_starts_with($body, $closedNamespace)) {
                            $edges[$caller][$body] = true;
                        }
                    }
                }
            }
        }

        $edgeLists = array_map(array_keys(...), $edges);

        $refusedLists = array_map(array_values(...), $refused);

        return new self($edgeLists, $refusedLists, self::leadingTo($edgeLists, array_keys($refused)), $roots);
    }

    /**
     * @return list<string>
     */
    public function roots(): array
    {
        return $this->roots;
    }

    /**
     * Each refused call the root reaches, with the shortest chain of methods to it.
     *
     * @return list<HandlerRefusedReach>
     */
    public function refusedReachedFrom(string $root): array
    {
        if (! isset($this->leading[$root])) {
            return [];
        }

        $cameFrom = [$root => null];
        $queue = [$root];
        $reached = [];

        for ($at = 0; $at < count($queue); $at++) {
            $method = $queue[$at];

            foreach ($this->refused[$method] ?? [] as $site) {
                $reached[] = new HandlerRefusedReach($site->call, $site->file, $site->line, self::chainTo(
                    $method,
                    $cameFrom,
                ));
            }

            foreach ($this->edges[$method] ?? [] as $next) {
                if (isset($this->leading[$next]) && ! array_key_exists($next, $cameFrom)) {
                    $cameFrom[$next] = $method;
                    $queue[] = $next;
                }
            }
        }

        return $reached;
    }

    /**
     * The method body a call of the target runs, and the body of each class below it that declares the method anew.
     *
     * @param  array<string, list<string>>  $implementers
     * @param  array<string, array<string, string>>  $bodies
     * @return list<string>
     */
    private static function bodiesOf(string $target, array $implementers, array $bodies): array
    {
        [$class, $method] = explode('::', $target, 2);
        $found = [$target => true];

        foreach ($implementers[$class] ?? [] as $implementer) {
            $declaring = $bodies[$implementer][$method] ?? null;

            if ($declaring !== null) {
                $found["{$declaring}::{$method}"] = true;
            }
        }

        return array_keys($found);
    }

    /**
     * Every method from which one of the methods holding a refused call is reachable, those included.
     *
     * @param  array<string, list<string>>  $edges
     * @param  list<string>  $holding
     * @return array<string, true>
     */
    private static function leadingTo(array $edges, array $holding): array
    {
        $callers = [];

        foreach ($edges as $caller => $targets) {
            foreach ($targets as $target) {
                $callers[$target][] = $caller;
            }
        }

        $leading = array_fill_keys($holding, true);
        $queue = $holding;

        for ($at = 0; $at < count($queue); $at++) {
            foreach ($callers[$queue[$at]] ?? [] as $caller) {
                if (! isset($leading[$caller])) {
                    $leading[$caller] = true;
                    $queue[] = $caller;
                }
            }
        }

        return $leading;
    }

    /**
     * @param  array<string, string|null>  $cameFrom
     * @return list<string>
     */
    private static function chainTo(string $method, array $cameFrom): array
    {
        $chain = [];

        for ($step = $method; $step !== null; $step = $cameFrom[$step]) {
            array_unshift($chain, $step);
        }

        return $chain;
    }
}
