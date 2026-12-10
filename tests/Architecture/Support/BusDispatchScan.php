<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\ClassLike;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Fixtures\BusDispatch\Commands\DispatchingHandler;
use Tests\Fixtures\BusDispatch\Listeners\RaiseFactListener;
use Tests\Fixtures\BusDispatch\Support\FactSendingSupport;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\DispatchToYield;

/**
 * Code that sends a fact or a command itself: a handler, a listener or a state that calls dispatch on an injected
 * dispatcher, the Event or Bus facade, or event(), and any class but the bus and its runners of states and hooks that
 * holds the bus's result frames. Each such class is one finding; bus code yields instead.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class BusDispatchScan extends ArchitectureValidator
{
    private const array BUS_FOLDERS = ['/Commands/', '/Listeners/'];

    private const array DISPATCHER_PROPERTIES = ['events', 'dispatcher', 'bus', 'commands'];

    private const string RESULT_FRAMES = 'App\\Bus\\Results\\ResultFrameFactory';

    /**
     * The namespaces that run bus code and so hand its answers to the result frames: the bus, the states and the hooks.
     */
    private const array RUNNER_NAMESPACES = ['App\\Bus\\', 'App\\States\\', 'App\\Drivers\\Hooks\\'];

    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'bus-dispatch:1';
    }

    public function collect(ParsedFile $file): array
    {
        $classes = NodeIndex::findInstanceOf($file->statements, ClassLike::class);
        $found = [];

        foreach ($classes as $class) {
            if ($class->namespacedName === null) {
                continue;
            }

            $name = $class->namespacedName->toString();
            $dispatches = self::isBusClass($file->path, $class)
                && NodeIndex::findFirst($class->stmts, self::isDispatch(...)) !== null;

            if ($dispatches || self::holdsResultFramesOutsideRunners($class, $name)) {
                $found[] = $name;
            }
        }

        return $found;
    }

    /**
     * Whether the class is bus code: it lives in a folder of commands or listeners, or it is an agent state.
     */
    private static function isBusClass(string $path, ClassLike $class): bool
    {
        $isState = $class->name !== null && str_ends_with($class->name->toString(), 'State');

        return $isState || array_any(self::BUS_FOLDERS, static fn (string $folder) => str_contains($path, $folder));
    }

    /**
     * Whether a class outside the bus and its runners takes the bus's result frames in its constructor, to hand a fact
     * to the bus itself.
     */
    private static function holdsResultFramesOutsideRunners(ClassLike $class, string $name): bool
    {
        $isRunner = array_any(self::RUNNER_NAMESPACES, static fn (string $prefix) => str_starts_with($name, $prefix));
        $constructor = $class->getMethod('__construct');

        if ($isRunner || $constructor === null) {
            return false;
        }

        return array_any($constructor->params, self::isResultFramesParameter(...));
    }

    private static function isResultFramesParameter(Param $parameter): bool
    {
        return $parameter->type instanceof Name && $parameter->type->toString() === self::RESULT_FRAMES;
    }

    /**
     * Whether the node sends something itself: event(), Event::dispatch or Bus::dispatch, or dispatch on a property
     * that holds a dispatcher.
     */
    public static function isDispatch(Node $node): bool
    {
        if ($node instanceof FuncCall) {
            return $node->name instanceof Name && $node->name->toString() === 'event';
        }

        if ($node instanceof StaticCall) {
            $isFacade = $node->class instanceof Name && in_array($node->class->getLast(), ['Event', 'Bus'], true);

            return $isFacade && self::isNamed($node->name, 'dispatch');
        }

        if (! $node instanceof MethodCall || ! self::isNamed($node->name, 'dispatch')) {
            return false;
        }

        $receiver = $node->var;

        return $receiver instanceof PropertyFetch
            && $receiver->name instanceof Identifier
            && in_array($receiver->name->toString(), self::DISPATCHER_PROPERTIES, true);
    }

    private static function isNamed(Node $name, string $expected): bool
    {
        return $name instanceof Identifier && $name->toString() === $expected;
    }

    /**
     * The tool that fixes what the rule finds.
     */
    public function fixingTool(): RefactorTool|null
    {
        return new DispatchToYield();
    }

    // ----------[ Tests ]----------

    /**
     * Bus code yields what it sends: a handler, a listener or a state never dispatches a fact or a command itself
     * through a dispatcher, the Event or Bus facade, or event(), and a support class never hands a fact to the bus's
     * result frames: it gives the fact back to the handler that yields it. It fails on every class it finds.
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
                return [new FixtureCase('a dispatching handler listener and support are found and a yielding handler is not', ['tests/Fixtures/BusDispatch'], ['Tests\Fixtures\BusDispatch\Commands\DispatchingHandler', 'Tests\Fixtures\BusDispatch\Listeners\RaiseFactListener', 'Tests\Fixtures\BusDispatch\Support\FactSendingSupport'], leftAfterTool: [FactSendingSupport::class]), new FixtureCase('no bus code dispatches itself', ['tests/Fixtures/BusDispatch'], ['Tests\Fixtures\BusDispatch\Commands\DispatchingHandler', 'Tests\Fixtures\BusDispatch\Listeners\RaiseFactListener', 'Tests\Fixtures\BusDispatch\Support\FactSendingSupport'])];
            }

            private const string FIXTURES = 'tests/Fixtures/BusDispatch';

            private const string FIX = 'Yield the fact or the command instead; php tools/refactor dispatch-to-yield '
                .'--in=<folder> shows the change and --apply makes it. A support class gives its fact back to the handler, which '
                .'yields it.';

            public function test_a_dispatching_handler_listener_and_support_are_found_and_a_yielding_handler_is_not(): void
            {
                $this->assertSame(
                    [DispatchingHandler::class, RaiseFactListener::class, FactSendingSupport::class],
                    self::dispatchersIn([base_path(self::FIXTURES)]),
                );
            }

            public function test_the_tool_leaves_only_the_support_class_for_a_person(): void
            {
                $found = self::findingsAfterTool(new DispatchToYield(), BusDispatchScan::class, [self::FIXTURES]);

                $this->assertSame([FactSendingSupport::class], $found);
            }

            public function test_no_bus_code_dispatches_itself(): void
            {
                $folders = [app_path(), ...DomainFileReader::domainCode()];

                $this->assertNoResults(self::dispatchersIn($folders), self::FIX);
            }

            /**
             * Every class of bus code in these folders that dispatches itself, sorted.
             *
             * @param  list<string>  $folders
             * @return list<string>
             */
            private static function dispatchersIn(array $folders): array
            {
                $found = [];

                foreach (ArchitectureTester::findingsInFolders(BusDispatchScan::class, $folders) as $classes) {
                    $found = [...$found, ...$classes];
                }

                sort($found);

                return $found;
            }
        };
    }
}
