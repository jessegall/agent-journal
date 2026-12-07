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
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Bus code that sends a fact or a command itself: a handler, a listener or a state that calls dispatch on an
 * injected dispatcher, the Event or Bus facade, or event(). Each such class is one finding; bus code yields instead.
 *
 * @implements FileScan<string>
 */
final readonly class BusDispatchScan implements FileScan
{
    private const array BUS_FOLDERS = ['/Commands/', '/Listeners/'];

    private const array DISPATCHER_PROPERTIES = ['events', 'dispatcher', 'bus', 'commands'];

    public function key(): string
    {
        return 'bus-dispatch-2';
    }

    public function resultsIn(ParsedFile $file): array
    {
        $classes = new NodeFinder()->findInstanceOf($file->statements, ClassLike::class);
        $found = [];

        foreach ($classes as $class) {
            if (! self::isBusClass($file->path, $class)) {
                continue;
            }

            $dispatches = new NodeFinder()->findFirst($class->stmts, self::isDispatch(...));

            if ($dispatches !== null && $class->namespacedName !== null) {
                $found[] = $class->namespacedName->toString();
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
     * Whether the node sends something itself: event(), Event::dispatch or Bus::dispatch, or dispatch on a property
     * that holds a dispatcher.
     */
    private static function isDispatch(Node $node): bool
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
}
