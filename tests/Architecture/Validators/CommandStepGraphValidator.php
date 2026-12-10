<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators;

use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Support\CallGraphScan;
use Tests\Architecture\Support\ModelFileList;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The call graph every command step rule judges: what each file's methods call, the model changes and the command
 * handlers' entries. What each method reaches is worked out once, over Tarjan's strongly connected components, so
 * shared code is walked a single time; each rule reads what the entries reach.
 *
 * @phpstan-type StepFact array{kind: 'edge'|'change'|'entry', from: string, to: string}
 * @phpstan-type Graph array{
 *     calls: array<string, list<string>>,
 *     changes: array<string, true>,
 *     entries: list<string>,
 *     changeNames: array<string, true>
 * }
 * @phpstan-type Walk array{
 *     visitOf: array<string, int>,
 *     lowestOf: array<string, int>,
 *     stack: list<string>,
 *     isOnStack: array<string, true>,
 *     visits: int,
 *     groupOf: array<string, int>,
 *     marksByGroup: array<int, array<string, true>>
 * }
 *
 * @extends ArchitectureValidator<StepFact>
 */
abstract readonly class CommandStepGraphValidator extends ArchitectureValidator
{
    /**
     * The bus runs every command and delivers every fact; a call into it is no step of the command.
     */
    private const string BUS = 'App\\Bus\\';

    /**
     * The graph's facts rest on the models' types, so the key holds a digest of every model file.
     */
    protected static function keyOf(string $name): string
    {
        return "{$name}:1-".ModelFileList::digest();
    }

    /**
     * @return list<string>
     */
    public function codeFiles(): array
    {
        return [
            base_path('tests/Architecture/Support/CallGraphScan.php'),
            base_path('tests/Architecture/Support/MethodTypeReader.php'),
            base_path('tests/Architecture/Validators/CommandStepGraphValidator.php'),
        ];
    }

    /**
     * @return list<StepFact>
     */
    public function collect(ParsedFile $file): array
    {
        return array_map(self::withoutLine(...), new CallGraphScan()->collect($file));
    }

    /**
     * @param  array<string, list<StepFact>>  $facts
     * @return list<string>
     */
    public function validate(array $facts): array
    {
        $graph = self::graphOf(array_merge([], ...array_values($facts)));
        $walk = ['visitOf' => [], 'lowestOf' => [], 'stack' => [], 'isOnStack' => [], 'visits' => 0, 'groupOf' => [],
            'marksByGroup' => []];

        foreach ($graph['entries'] as $entry) {
            if (! isset($walk['visitOf'][$entry])) {
                self::visit($entry, $graph, $walk);
            }
        }

        return $this->reportOf($graph, $walk);
    }

    /**
     * The findings of the rule, from the marks each entry reaches.
     *
     * @param  Graph  $graph
     * @param  Walk  $walk
     * @return list<string>
     */
    abstract protected function reportOf(array $graph, array $walk): array;

    /**
     * The marks the method reaches that start with the prefix, without it.
     *
     * @param  Walk  $walk
     * @return list<string>
     */
    protected static function marksOf(array $walk, string $method, string $prefix): array
    {
        $marks = array_keys($walk['marksByGroup'][$walk['groupOf'][$method]] ?? []);
        $kept = array_filter($marks, static fn (string $mark) => str_starts_with($mark, $prefix));

        return array_values(array_map(static fn (string $mark) => substr($mark, strlen($prefix)), $kept));
    }

    /**
     * The command a handler's entry handles: ShipOrder for ShipOrderHandler::handle.
     */
    protected static function commandOf(string $entry): string
    {
        $handler = class_basename(explode('::', $entry)[0]);

        return str_ends_with($handler, 'Handler') ? substr($handler, 0, -7) : $handler;
    }

    protected static function shortNameOf(string $method): string
    {
        [$class, $name] = explode('::', $method) + [1 => ''];

        return class_basename($class)."::{$name}";
    }

    /**
     * @param  array{kind: 'edge'|'change'|'entry', from: string, to: string, line: int}  $fact
     * @return StepFact
     */
    private static function withoutLine(array $fact): array
    {
        return ['kind' => $fact['kind'], 'from' => $fact['from'], 'to' => $fact['to']];
    }

    /**
     * @param  list<StepFact>  $facts
     * @return Graph
     */
    private static function graphOf(array $facts): array
    {
        $graph = ['calls' => [], 'changes' => [], 'entries' => [], 'changeNames' => []];

        foreach ($facts as $fact) {
            match ($fact['kind']) {
                'edge' => $graph['calls'][$fact['from']][] = $fact['to'],
                'change' => $graph['changes'][$fact['from']] = true,
                'entry' => $graph['entries'][] = $fact['from'],
            };
        }

        foreach (array_keys($graph['changes']) as $change) {
            $graph['changeNames'][self::methodOf($change)] = true;
        }

        return $graph;
    }

    /**
     * Tarjan's visit: numbers the method, walks what it calls, and closes its group when it is the group's root,
     * giving the group its own marks and those of every group it calls.
     *
     * @param  Graph  $graph
     * @param  Walk  $walk
     */
    private static function visit(string $method, array $graph, array &$walk): void
    {
        $walk['visitOf'][$method] = $walk['lowestOf'][$method] = $walk['visits']++;
        $walk['stack'][] = $method;
        $walk['isOnStack'][$method] = true;

        foreach ($graph['calls'][$method] ?? [] as $callee) {
            if (str_starts_with($callee, '?::') || str_starts_with($callee, self::BUS)) {
                continue;
            }

            if (! isset($walk['visitOf'][$callee])) {
                self::visit($callee, $graph, $walk);
                $walk['lowestOf'][$method] = min($walk['lowestOf'][$method], $walk['lowestOf'][$callee]);
            } elseif (isset($walk['isOnStack'][$callee])) {
                $walk['lowestOf'][$method] = min($walk['lowestOf'][$method], $walk['visitOf'][$callee]);
            }
        }

        if ($walk['lowestOf'][$method] === $walk['visitOf'][$method]) {
            self::closeGroup($method, $graph, $walk);
        }
    }

    /**
     * @param  Graph  $graph
     * @param  Walk  $walk
     */
    private static function closeGroup(string $root, array $graph, array &$walk): void
    {
        $group = count($walk['marksByGroup']);
        $members = [];

        do {
            $member = array_pop($walk['stack']);
            unset($walk['isOnStack'][$member]);
            $walk['groupOf'][$member] = $group;
            $members[] = $member;
        } while ($member !== $root);

        $marks = [];

        foreach ($members as $member) {
            $marks += self::marksOfMethodAlone($member, $graph);

            foreach ($graph['calls'][$member] ?? [] as $callee) {
                $calleeGroup = $walk['groupOf'][$callee] ?? null;

                if ($calleeGroup !== null && $calleeGroup !== $group) {
                    $marks += $walk['marksByGroup'][$calleeGroup];
                }
            }
        }

        $walk['marksByGroup'][$group] = $marks;
    }

    /**
     * The marks of the method alone: itself when it is a change, and each untyped call it makes named like a change.
     *
     * @param  Graph  $graph
     * @return array<string, true>
     */
    private static function marksOfMethodAlone(string $method, array $graph): array
    {
        $marks = isset($graph['changes'][$method]) ? ["change:{$method}" => true] : [];

        foreach ($graph['calls'][$method] ?? [] as $callee) {
            $name = self::methodOf($callee);

            if (str_starts_with($callee, '?::') && isset($graph['changeNames'][$name])) {
                $finding = UnknownReceiverValidator::findingOf(self::shortNameOf($method), $name);
                $marks["unknown:{$finding}"] = true;
            }
        }

        return $marks;
    }

    private static function methodOf(string $method): string
    {
        return explode('::', $method)[1] ?? $method;
    }
}
