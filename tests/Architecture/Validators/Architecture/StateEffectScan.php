<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Architecture;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The calls inside a state's methods that change something directly: running a command, writing a row, sending an
 * event or a job, writing a file or starting a process. A state answers with commands the engine runs; constructing
 * and returning one is not a call here.
 *
 * @extends CodeValidator<string>
 */
final readonly class StateEffectScan extends CodeValidator
{
    /**
     * The state.
     */
    public const string STATE = 'App\Engine\States\ActorState';

    /**
     * The participant.
     */
    public const string PARTICIPANT = 'App\Engine\States\StateReceiver';

    /**
     * Method names that run, write, send or start, on any receiver.
     */
    private const array METHODS = [
        'run',
        'runGuarded',
        'dispatch',
        'dispatchSync',
        'dispatchNow',
        'save',
        'saveQuietly',
        'update',
        'create',
        'delete',
        'forceDelete',
        'insert',
        'upsert',
        'increment',
        'decrement',
        'push',
        'pushOn',
        'later',
        'put',
        'append',
        'prepend',
        'store',
        'storeAs',
        'raise',
        'start',
    ];

    /**
     * Classes whose static calls only build a value, which changes nothing.
     */
    private const array VALUE_CLASSES = [
        'PhpOption\\None',
        'PhpOption\\Some',
        'App\\Engine\\Options\\None',
        'App\\Engine\\Options\\Some',
        'None',
        'Some',
    ];

    /**
     * Functions that write files, start processes or send events.
     */
    private const array FUNCTIONS = [
        'file_put_contents',
        'fwrite',
        'unlink',
        'rename',
        'mkdir',
        'rmdir',
        'copy',
        'touch',
        'exec',
        'shell_exec',
        'system',
        'passthru',
        'proc_open',
        'popen',
        'event',
        'dispatch',
    ];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'state-effects-3';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $results = [];
        $inStates = str_contains($file->path, '/States/');

        foreach (NodeIndex::find($file->statements, fn (Node $node) => self::isStatePiece($node, $inStates)) as $type) {
            /** @var Stmt\Class_|Stmt\Trait_ $type */
            $name = self::identifier($type->name);

            foreach ($type->getMethods() as $method) {
                foreach (NodeIndex::find($method->stmts ?? [], fn (Node $node) => self::isEffect($node)) as $call) {
                    $results[] = sprintf('%d %s::%s %s', $call->getStartLine(), $name, $method->name, self::callOf($call));
                }
            }
        }

        return $results;
    }

    /**
     * A class extending the base state, or a trait kept beside the states for them to share.
     */
    private static function isStatePiece(Node $node, bool $isInStates): bool
    {
        if ($node instanceof Stmt\Trait_) {
            return $isInStates;
        }

        return $node instanceof Stmt\Class_
            && $node->extends instanceof Name
            && ParsedFile::matchesType($node->extends->toString(), self::PARTICIPANT);
    }

    /**
     * @param  Node  $node
     * @return bool
     */
    private static function isEffect(Node $node): bool
    {
        if ($node instanceof Expr\FuncCall) {
            return $node->name instanceof Name && in_array($node->name->toLowerString(), self::FUNCTIONS, true);
        }

        $isCall = $node instanceof Expr\MethodCall || $node instanceof Expr\NullsafeMethodCall
            || ($node instanceof Expr\StaticCall && ! self::makesAValue($node));

        return $isCall && $node->name instanceof Node\Identifier && in_array($node->name->toString(), self::METHODS, true);
    }

    /**
     * Whether the static call only builds a value, such as None::create() for an answer with nothing in it.
     */
    private static function makesAValue(Expr\StaticCall $call): bool
    {
        return $call->class instanceof Name && in_array($call->class->toString(), self::VALUE_CLASSES, true);
    }

    /**
     * @param  Node  $call
     * @return string
     */
    private static function callOf(Node $call): string
    {
        if ($call instanceof Expr\FuncCall && $call->name instanceof Name) {
            return 'calls '.$call->name->toString();
        }

        /** @var Expr\MethodCall|Expr\NullsafeMethodCall|Expr\StaticCall $call */
        $class = $call instanceof Expr\StaticCall && $call->class instanceof Name ? $call->class->toString().'::' : '';

        return 'calls '.$class.self::identifier($call->name);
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
     * A state's methods change nothing themselves: they answer with commands the engine runs. It reads
     * the calls written in the states and their traits; a collaborator that changes something, or dynamic PHP, stays a
     * matter for review.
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
                    new FixtureCase('no production state changes anything itself', ['tests/Fixtures/Hooks/StateEffects'], [
                        '26 RunsTheBus::onStopRequested calls run',
                        '21 WritesARecord::onStopRequested calls save',
                    ]),
                    new FixtureCase('a state running the bus or writing a record is named and one returning a command passes', ['tests/Fixtures/Hooks/StateEffects'], [
                        '26 RunsTheBus::onStopRequested calls run',
                        '21 WritesARecord::onStopRequested calls save',
                    ]),
                ];
            }

            /**
             * Where the states live: Core's areas and every domain's code.
             */
            private const array STATE_FOLDERS = [
                'app',
                'domain/*/src',
            ];

            /**
             * The fixtures.
             */
            private const string FIXTURES = 'tests/Fixtures/Hooks/StateEffects';

            public function test_no_production_state_changes_anything_itself(): void
            {
                $this->assertNoResults($this->effectsIn(array_map(base_path(...), self::STATE_FOLDERS)));
            }

            public function test_a_state_running_the_bus_or_writing_a_record_is_named_and_one_returning_a_command_passes(): void
            {
                $this->assertSame([
                    self::FIXTURES.'/RunsTheBus.php:26',
                    self::FIXTURES.'/WritesARecord.php:21',
                ], self::locationsOf($this->effectsIn([base_path(self::FIXTURES)])));
            }

            /**
             * @param  list<string>  $folders
             * @return list<string>
             */
            private function effectsIn(array $folders): array
            {
                $found = [];

                foreach (CodeValidatorRegistry::findingsInFolders(StateEffectScan::class, $folders) as $path => $effects) {
                    $file = substr($path, strlen(base_path()) + 1);

                    if (str_contains($file, '/tests/')) {
                        continue;
                    }

                    foreach ($effects as $effect) {
                        [$line, $call] = explode(' ', $effect, 2);

                        $found[] = "{$file}:{$line} {$call}";
                    }
                }

                sort($found);

                return $found;
            }
        };
    }
}
