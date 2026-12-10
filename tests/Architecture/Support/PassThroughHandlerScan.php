<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Stmt;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The command handlers whose handle() only hands on to one other command: it yields one new command, outside any
 * loop, and otherwise only reads its resolvers and its command, returns early or throws. Each is reported as
 * 'pass-through <Handler> yields only <Command>'. PassThroughHandlersTest reads it.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class PassThroughHandlerScan extends ArchitectureValidator
{
    /**
     * The calls that only read: a resolver's reads and an option's questions.
     */
    private const array READING_CALLS = ['resolve', 'exists', 'isDefined', 'isEmpty', 'get'];

    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'pass-through-handlers-1';
    }

    /**
     * @return list<string>
     */
    public function collect(ParsedFile $file): array
    {
        $found = [];

        $classes = NodeIndex::findInstanceOf($file->statements, Stmt\Class_::class);

        foreach (array_filter($classes, self::isHandler(...)) as $class) {
            $yielded = self::onlyYieldedCommandIn($class);

            if ($yielded !== null) {
                $found[] = self::findingOf((string) $class->name, $yielded);
            }
        }

        return $found;
    }

    /**
     * The finding for a handler that only yields the command.
     */
    public static function findingOf(string $handler, string $command): string
    {
        return "pass-through {$handler} yields only {$command}";
    }

    private static function isHandler(Stmt\Class_ $class): bool
    {
        foreach ($class->implements as $interface) {
            if ($interface->getLast() === 'CommandHandler') {
                return true;
            }
        }

        return false;
    }

    /**
     * The one command the handler's handle() yields when it does nothing else, or null.
     */
    private static function onlyYieldedCommandIn(Stmt\Class_ $handler): string|null
    {
        $handle = $handler->getMethod('handle');

        if ($handle === null) {
            return null;
        }

        return self::onlyYieldedCommandOf($handle);
    }

    /**
     * The short name of the one command handle() yields when it does nothing else, or null.
     */
    private static function onlyYieldedCommandOf(Stmt\ClassMethod $handle): string|null
    {
        $yields = NodeIndex::find($handle->stmts ?? [], self::isYield(...));
        $loops = NodeIndex::find($handle->stmts ?? [], self::isLoop(...));
        $commands = NodeIndex::findInstanceOf($yields, Expr\New_::class);
        $works = NodeIndex::find($handle->stmts ?? [], self::isWork(...));
        $isPassThrough = count($yields) === 1 && count($commands) === 1 && $loops === [] && $works === [];

        if (! $isPassThrough) {
            return null;
        }

        $class = $commands[0]->class;

        return $class instanceof Node\Name ? $class->getLast() : null;
    }

    private static function isYield(Node $node): bool
    {
        return $node instanceof Expr\Yield_ || $node instanceof Expr\YieldFrom;
    }

    private static function isLoop(Node $node): bool
    {
        return $node instanceof Stmt\Foreach_ || $node instanceof Stmt\For_ || $node instanceof Stmt\While_
            || $node instanceof Stmt\Do_;
    }

    /**
     * Whether the node does work of its own: a call other than a read of a resolver, an option or the command, a
     * static or function call, a write to a property, or a closure.
     */
    private static function isWork(Node $node): bool
    {
        return match (true) {
            $node instanceof Expr\MethodCall, $node instanceof Expr\NullsafeMethodCall => ! self::isReadingCall($node),
            $node instanceof Expr\StaticCall => ! self::isNamedCall($node, 'childResult'),
            $node instanceof Expr\FuncCall, $node instanceof Expr\Closure, $node instanceof Expr\ArrowFunction => true,
            $node instanceof Expr\Assign => $node->var instanceof Expr\PropertyFetch,
            default => false,
        };
    }

    private static function isReadingCall(Expr\MethodCall|Expr\NullsafeMethodCall $call): bool
    {
        $name = $call->name instanceof Node\Identifier ? $call->name->toString() : '';
        $isOnCommand = $call->var instanceof Expr\Variable && $call->var->name === 'command';

        return $isOnCommand || $name === 'childResult' || in_array($name, self::READING_CALLS, true);
    }

    private static function isNamedCall(Expr\StaticCall $call, string $name): bool
    {
        return $call->name instanceof Node\Identifier && $call->name->toString() === $name;
    }

    // ----------[ Tests ]----------

    /**
     * No command handler only hands on to one other command: such a command is merged into the one it yields, which takes
     * its entry, policy and callers. A composite that yields two or more commands as the steps of one action stays.
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            public function fixtures(): array
            {
                return [new FixtureCase('a pass through is found and a composite or a handler that works is not', ['tests/Fixtures/PassThroughHandlers'], ['pass-through ForwardNoteHandler yields only ArchiveNoteCommand']), new FixtureCase('no handler only hands on to one other command', ['tests/Fixtures/PassThroughHandlers'], ['pass-through ForwardNoteHandler yields only ArchiveNoteCommand'])];
            }

            private const string FIXTURES = 'tests/Fixtures/PassThroughHandlers';

            public function test_a_pass_through_is_found_and_a_composite_or_a_handler_that_works_is_not(): void
            {
                $this->assertSame(
                    [PassThroughHandlerScan::findingOf('ForwardNoteHandler', 'ArchiveNoteCommand')],
                    self::findingsIn([base_path(self::FIXTURES)]),
                );
            }

            public function test_no_handler_only_hands_on_to_one_other_command(): void
            {
                $found = self::findingsIn([app_path(), ...DomainFileReader::domainCode()]);

                $this->assertNoResults($found, 'Merge each into the command it yields, with its entry, policy, callers and test:');
            }

            /**
             * @param  list<string>  $folders
             * @return list<string>
             */
            private static function findingsIn(array $folders): array
            {
                $found = [];

                foreach (ArchitectureTester::findingsInFolders(PassThroughHandlerScan::class, $folders) as $findings) {
                    array_push($found, ...$findings);
                }

                sort($found);

                return $found;
            }
        };
    }
}
