<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Architecture;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Scalar\String_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The calls that persist a live stack (insert, save its frames, close it) and, in a file that names the stack row, the
 * writes of its frames and status, each with its line.
 *
 * @extends CodeValidator<string>
 */
final readonly class StackWriteScan extends CodeValidator
{
    /**
     * The record.
     */
    public const string RECORD = 'App\\Agents\\Models\\AgentStackRecord';

    /**
     * The stack row's persisting methods, named only by the stack row.
     */
    private const array PERSISTING = ['insertIfMissing', 'saveFrames', 'closeAt'];

    /**
     * Persisting method names other classes share, judged only where the file names the stack row.
     */
    private const array SHARED_NAMES = ['startFor', 'setRawAttributes', 'forceFill', 'update'];

    /**
     * The columns.
     */
    private const array COLUMNS = ['frames', 'status'];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'stack-writes-1';
    }

    /**
     * Every folder of the domains.
     *
     * @return list<string>
     */
    #[Override]
    public function alsoReads(): array
    {
        return [base_path('domain')];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $namesRecord = NodeIndex::findFirst(
            $file->statements,
            fn (Node $node) => $node instanceof Node\Name && $node->toString() === self::RECORD,
        ) !== null;

        $results = [];

        foreach (NodeIndex::find($file->statements, self::persists(?, $namesRecord)) as $node) {
            $results[] = $node->getStartLine().' '.self::describe($node);
        }

        return $results;
    }

    /**
     * @param  Node  $node
     * @param  bool  $namesRecord
     * @return bool
     */
    private static function persists(Node $node, bool $namesRecord): bool
    {
        $isCall = $node instanceof Expr\MethodCall || $node instanceof Expr\StaticCall
            || $node instanceof Expr\NullsafeMethodCall;

        if ($isCall && $node->name instanceof Node\Identifier) {
            $name = self::identifier($node->name);

            return in_array($name, self::PERSISTING, true)
                || ($namesRecord && in_array($name, self::SHARED_NAMES, true) && self::setsColumns($node));
        }

        return $namesRecord && $node instanceof Expr\Assign && $node->var instanceof Expr\PropertyFetch
            && $node->var->name instanceof Node\Identifier && in_array(self::identifier($node->var->name), self::COLUMNS, true);
    }

    /**
     * A shared name counts when it is startFor, or when its array argument sets frames or status.
     */
    private static function setsColumns(Expr\MethodCall|Expr\StaticCall|Expr\NullsafeMethodCall $call): bool
    {
        if (self::identifier($call->name) === 'startFor') {
            return true;
        }

        foreach ($call->getArgs() as $argument) {
            if (! $argument->value instanceof Expr\Array_) {
                continue;
            }

            foreach ($argument->value->items as $item) {
                if ($item->key instanceof String_ && in_array($item->key->value, self::COLUMNS, true)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @param  Node  $node
     * @return string
     */
    private static function describe(Node $node): string
    {
        if ($node instanceof Expr\Assign && $node->var instanceof Expr\PropertyFetch) {
            return 'writes '.self::identifier($node->var->name);
        }

        /** @var Expr\MethodCall|Expr\StaticCall|Expr\NullsafeMethodCall $node */
        return 'calls '.self::identifier($node->name);
    }

    /**
     * @param  Expr|Node\Identifier  $name
     * @return string
     */
    private static function identifier(Expr|Node\Identifier $name): string
    {
        if ($name instanceof Node\Identifier) {
            return $name->toString();
        }

        return '';
    }

    // ----------[ Tests ]----------

    /**
     * A live stack is persisted only through the shared transition path, so every change settles its frames' lifecycle
     *. Whether a change rolls back or keeps its order is proved by the lifecycle tests, not here.
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new FixtureCase('only the shared path persists a live stack', ['tests/Fixtures/Hooks/StackPersistence'], [
                        '25 calls saveFrames',
                        '23 writes frames',
                    ]),
                    new FixtureCase('a new action saving frames and a raw frames write are named', ['tests/Fixtures/Hooks/StackPersistence'], [
                        '25 calls saveFrames',
                        '23 writes frames',
                    ]),
                ];
            }

            /**
             * The shared path: the push, the engine's own stack changes, the hook pipeline's save, opening and closing a
             * stack, history pruning and the stack row itself.
             */
            private const array SHARED_PATH = [
                'app/Deprecated/States/Engine/StatePush.php',
                'app/Deprecated/States/Engine/Concerns/PushesStates.php',
                'app/Deprecated/States/Engine/EngineStackPusher.php',
                'app/Deprecated/Drivers/Hooks/Pipes/Answer/SaveCall.php',
                'app/Deprecated/Sessions/Commands/OpenSessionStack/OpenSessionStackHandler.php',
                'app/Deprecated/Sessions/Commands/CloseSessionStack/CloseSessionStackHandler.php',
                'app/Deprecated/Records/Commands/PruneModels/PruneModelsHandler.php',
                'app/Agents/Models/AgentStackRecord.php',
            ];

            /**
             * The fixtures.
             */
            private const string FIXTURES = 'tests/Fixtures/Hooks/StackPersistence';

            public function test_only_the_shared_path_persists_a_live_stack(): void
            {
                $this->assertNoResults($this->writesIn(['app', 'domain']));
            }

            public function test_a_new_action_saving_frames_and_a_raw_frames_write_are_named(): void
            {
                $this->assertSame([
                    self::FIXTURES.'/SavesFramesDirectly.php:25',
                    self::FIXTURES.'/WritesFramesRaw.php:23',
                ], self::locationsOf($this->writesIn([self::FIXTURES])));
            }

            /**
             * @param  list<string>  $folders
             * @return list<string>
             */
            private function writesIn(array $folders): array
            {
                $found = [];

                foreach (CodeValidatorRegistry::findingsInFolders(
                    StackWriteScan::class,
                    array_map(base_path(...), $folders),
                ) as $path => $writes) {
                    $file = substr($path, strlen(base_path()) + 1);

                    if (str_contains($file, '/tests/')) {
                        continue;
                    }

                    if (in_array($file, self::SHARED_PATH, true)) {
                        continue;
                    }

                    foreach ($writes as $write) {
                        [$line, $what] = explode(' ', $write, 2);

                        $found[] = "{$file}:{$line} {$what}";
                    }
                }

                sort($found);

                return $found;
            }
        };
    }
}
