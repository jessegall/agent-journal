<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\ScanCache;

/**
 * Finds every model change that more than one command reaches. A change is a public model method that writes its own
 * rows; a handler reaches it through anything it calls (a model method, a parent's relation API, a support class or a
 * service), but not through a command it yields. Each change has one command that makes it, and the others yield it.
 *
 * What a method reaches is worked out once for every method, with the methods that call each other in a circle taken
 * as one group (Tarjan's strongly connected components), so shared code is walked a single time.
 *
 * @phpstan-import-type GraphFact from CallGraphScan
 */
final class CommandStepCheck
{
    /**
     * The methods each method calls.
     *
     * @var array<string, list<string>>
     */
    private array $calls = [];

    /**
     * @var array<string, true>
     */
    private array $changes = [];

    /**
     * Each handler's handle(), as Class::handle.
     *
     * @var list<string>
     */
    private array $entries = [];

    /**
     * The method names of the changes, for the calls whose receiver is unknown.
     *
     * @var array<string, true>
     */
    private array $changeNames = [];

    /**
     * What each group of methods reaches: "change:Class::method" for a change, "unknown:<line>" for a call named like a
     * change on a receiver whose class the code does not show.
     *
     * @var array<int, array<string, true>>
     */
    private array $marksByGroup = [];

    /**
     * The group each method belongs to, once Tarjan's walk has met it.
     *
     * @var array<string, int>
     */
    private array $groupOf = [];

    /**
     * Tarjan's walk: each method's visit number, its lowest reachable visit number, and the methods on the stack.
     *
     * @var array<string, int>
     */
    private array $visitOf = [];

    /**
     * @var array<string, int>
     */
    private array $lowestOf = [];

    /**
     * @var list<string>
     */
    private array $stack = [];

    /**
     * @var array<string, true>
     */
    private array $isOnStack = [];

    private int $visits = 0;

    /**
     * @param  list<string>  $folders
     */
    public function __construct(array $folders)
    {
        $facts = ScanCache::findings(new CallGraphScan(), DomainFileReader::in($folders));

        foreach ($facts as $fact) {
            $this->add($fact);
        }

        foreach (array_keys($this->changes) as $change) {
            $this->changeNames[self::methodOf($change)] = true;
        }

        foreach ($this->entries as $entry) {
            if (! isset($this->visitOf[$entry])) {
                $this->visit($entry);
            }
        }
    }

    /**
     * Each change more than one command reaches, with those commands.
     *
     * @return list<string>
     */
    public function findings(): array
    {
        $commandsByChange = [];

        foreach ($this->entries as $entry) {
            foreach ($this->marksOf($entry, 'change:') as $change) {
                $commandsByChange[$change][] = self::commandOf($entry);
            }
        }

        $findings = [];

        foreach ($commandsByChange as $change => $commands) {
            if (count($commands) > 1) {
                sort($commands);
                $findings[] = self::shortNameOf($change).' is made by '.implode(', ', $commands);
            }
        }

        sort($findings);

        return $findings;
    }

    /**
     * Each call a handler makes, directly or through what it calls, whose receiver's class the code does not show,
     * when a change has that method name: the walk cannot tell whether it reaches the change.
     *
     * @return list<string>
     */
    public function unknownReceivers(): array
    {
        $unknowns = [];

        foreach ($this->entries as $entry) {
            array_push($unknowns, ...$this->marksOf($entry, 'unknown:'));
        }

        $unknowns = array_values(array_unique($unknowns));
        sort($unknowns);

        return $unknowns;
    }

    // ----------[ Internals ]----------

    /**
     * @param  GraphFact  $fact
     */
    private function add(array $fact): void
    {
        match ($fact['kind']) {
            'edge' => $this->calls[$fact['from']][] = $fact['to'],
            'change' => $this->changes[$fact['from']] = true,
            'entry' => $this->entries[] = $fact['from'],
        };
    }

    /**
     * The marks the method reaches that start with the prefix, without it.
     *
     * @return list<string>
     */
    private function marksOf(string $method, string $prefix): array
    {
        $marks = array_keys($this->marksByGroup[$this->groupOf[$method]] ?? []);
        $kept = array_filter($marks, static fn (string $mark) => str_starts_with($mark, $prefix));

        return array_values(array_map(static fn (string $mark) => substr($mark, strlen($prefix)), $kept));
    }

    /**
     * Tarjan's visit: numbers the method, walks what it calls, and closes its group when it is the group's root,
     * giving the group its own marks and those of every group it calls.
     */
    private function visit(string $method): void
    {
        $this->visitOf[$method] = $this->lowestOf[$method] = $this->visits++;
        $this->stack[] = $method;
        $this->isOnStack[$method] = true;

        foreach ($this->calls[$method] ?? [] as $callee) {
            if (str_starts_with($callee, '?::')) {
                continue;
            }

            if (! isset($this->visitOf[$callee])) {
                $this->visit($callee);
                $this->lowestOf[$method] = min($this->lowestOf[$method], $this->lowestOf[$callee]);
            } elseif (isset($this->isOnStack[$callee])) {
                $this->lowestOf[$method] = min($this->lowestOf[$method], $this->visitOf[$callee]);
            }
        }

        if ($this->lowestOf[$method] === $this->visitOf[$method]) {
            $this->closeGroup($method);
        }
    }

    private function closeGroup(string $root): void
    {
        $group = count($this->marksByGroup);
        $members = [];

        do {
            $member = array_pop($this->stack);
            unset($this->isOnStack[$member]);
            $this->groupOf[$member] = $group;
            $members[] = $member;
        } while ($member !== $root);

        $marks = [];

        foreach ($members as $member) {
            $marks += $this->marksOfMethodAlone($member);

            foreach ($this->calls[$member] ?? [] as $callee) {
                $calleeGroup = $this->groupOf[$callee] ?? null;

                if ($calleeGroup !== null && $calleeGroup !== $group) {
                    $marks += $this->marksByGroup[$calleeGroup];
                }
            }
        }

        $this->marksByGroup[$group] = $marks;
    }

    /**
     * The marks of the method alone: itself when it is a change, and each untyped call it makes named like a change.
     *
     * @return array<string, true>
     */
    private function marksOfMethodAlone(string $method): array
    {
        $marks = isset($this->changes[$method]) ? ["change:{$method}" => true] : [];

        foreach ($this->calls[$method] ?? [] as $callee) {
            $name = self::methodOf($callee);

            if (str_starts_with($callee, '?::') && isset($this->changeNames[$name])) {
                $marks['unknown:'.self::shortNameOf($method)." calls {$name}() on a value whose class it does not show"] = true;
            }
        }

        return $marks;
    }

    /**
     * The command a handler's entry handles: ShipOrder for ShipOrderHandler::handle.
     */
    private static function commandOf(string $entry): string
    {
        $handler = class_basename(explode('::', $entry)[0]);

        return str_ends_with($handler, 'Handler') ? substr($handler, 0, -7) : $handler;
    }

    private static function methodOf(string $method): string
    {
        return explode('::', $method)[1] ?? $method;
    }

    private static function shortNameOf(string $method): string
    {
        [$class, $name] = explode('::', $method) + [1 => ''];

        return class_basename($class)."::{$name}";
    }
}
