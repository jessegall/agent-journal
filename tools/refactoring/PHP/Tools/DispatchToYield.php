<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools;

use LogicException;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt;
use PhpParser\Node\UseItem;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\BusDispatchScan;
use Tools\Refactoring\PHP\Steps\DropUnusedImports;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Fixes what BusDispatchTest finds: turns a handler's, listener's or state's own dispatch into a yield, yields from a
 * method handle() calls, and drops the dispatcher it no longer uses. What it cannot turn is listed on stderr for a hand
 * fix.
 */
final class DispatchToYield extends RefactorTool
{
    private const array DISPATCHER_PROPERTIES = [
        'events',
        'dispatcher',
        'bus',
        'commands',
    ];

    // ----------[ Steps ]----------

    protected function steps(): array
    {
        return [
            $this->yieldDispatches(...),
            DropUnusedImports::class,
        ];
    }

    private function yieldDispatches(CodebaseTree $tree): void
    {
        foreach ($tree->files(['dispatch', 'event(']) as $file) {
            $class = $file->nodesOf(Stmt\Class_::class)[0] ?? null;

            if ($class !== null) {
                $this->yieldInClass($file, $class);
            }
        }
    }

    private function yieldInClass(TreeFile $file, Stmt\Class_ $class): void
    {
        $dispatches = TreeFile::findIn($class->stmts, BusDispatchScan::isDispatch(...));

        if ($dispatches === []) {
            return;
        }

        $handle = $class->getMethod('handle');

        if ($handle === null) {
            self::note($file, 'it dispatches but has no handle() to yield from');

            return;
        }

        $yielding = $this->yieldingMethodsOf($file, $class);

        if ($yielding === []) {
            return;
        }

        foreach ($yielding as $method => $statements) {
            $this->yieldMethod($file, $class->getMethods()[$method], $statements, $handle);
        }

        if (! in_array($handle, array_map(static fn (int $index) => $class->getMethods()[$index], array_keys($yielding)), true)) {
            self::makeGenerator($file, $handle);
        }

        $this->dropDispatchers($class, $dispatches);
        self::importGenerator($file);
        $file->markChanged();
    }

    /**
     * The dispatch statements of each method that has any, by the method's place among the class's methods.
     *
     * @return array<int, list<Stmt\Expression>>
     */
    private function yieldingMethodsOf(TreeFile $file, Stmt\Class_ $class): array
    {
        $yielding = [];

        foreach ($class->getMethods() as $index => $method) {
            $statements = self::dispatchStatementsIn($file, $method);

            if ($statements !== []) {
                $yielding[$index] = $statements;
            }
        }

        return $yielding;
    }

    /**
     * The statements of the method that are a dispatch alone, outside any closure; any other dispatch is noted.
     *
     * @return list<Stmt\Expression>
     */
    private static function dispatchStatementsIn(TreeFile $file, Stmt\ClassMethod $method): array
    {
        $statements = [];

        foreach (TreeFile::findIn($method->stmts ?? [], BusDispatchScan::isDispatch(...)) as $call) {
            $statement = $call->getAttribute('parent');

            if (! $statement instanceof Stmt\Expression || self::isInClosure($statement, $method)) {
                self::note($file, "{$method->name}() dispatches inside an expression or a closure");

                continue;
            }

            $statements[] = $statement;
        }

        return $statements;
    }

    private static function isInClosure(Node $node, Stmt\ClassMethod $method): bool
    {
        for ($parent = $node->getAttribute('parent'); $parent !== $method; $parent = $parent->getAttribute('parent')) {
            if ($parent instanceof Expr\Closure) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  list<Stmt\Expression>  $statements
     */
    private function yieldMethod(TreeFile $file, Stmt\ClassMethod $method, array $statements, Stmt\ClassMethod $handle): void
    {
        foreach ($statements as $statement) {
            $call = $statement->expr;
            $argument = $call instanceof Expr\CallLike ? $call->getArgs()[0] : throw new LogicException('A dispatch holds a call.');
            $statement->expr = new Expr\Yield_($argument->value);
        }

        self::makeGenerator($file, $method);

        if ($method !== $handle) {
            self::yieldFromCalls($file, $handle, $method);
        }
    }

    /**
     * Makes the calls of handle() to a method that now yields `yield from`; another call is noted.
     */
    private static function yieldFromCalls(TreeFile $file, Stmt\ClassMethod $handle, Stmt\ClassMethod $method): void
    {
        $name = $method->name->toString();
        $calls = TreeFile::findIn($handle->stmts ?? [], static fn (Node $node) => $node instanceof Expr\MethodCall
            && $node->var instanceof Expr\Variable
            && $node->var->name === 'this'
            && $node->name instanceof Identifier
            && $node->name->toString() === $name);

        self::note($file, "{$name}() now yields: move its yield into handle()");

        foreach ($calls as $call) {
            $statement = $call->getAttribute('parent');

            if (! $statement instanceof Stmt\Expression) {
                self::note($file, "handle() uses what {$name}() returns");

                continue;
            }

            $statement->expr = new Expr\YieldFrom($call);
        }
    }

    /**
     * Makes a void method return a Generator; another return type is noted.
     */
    private static function makeGenerator(TreeFile $file, Stmt\ClassMethod $method): void
    {
        $type = $method->returnType;

        if ($type instanceof Identifier && $type->toString() === 'void') {
            $method->returnType = new Name('Generator');

            return;
        }

        if (! $type instanceof Name || $type->getLast() !== 'Generator') {
            self::note($file, "{$method->name}() returns a value: return it from the generator by hand");

            return;
        }

        if (str_contains((string) $method->getDocComment()?->getText(), '@return Generator<')) {
            self::note($file, "{$method->name}() has a Generator type: add the yielded fact to its @return");
        }
    }

    /**
     * Takes out each promoted dispatcher the class read only to dispatch, and the constructor when nothing is left in it.
     *
     * @param  list<Node>  $dispatches
     */
    private function dropDispatchers(Stmt\Class_ $class, array $dispatches): void
    {
        $constructor = $class->getMethod('__construct');

        if ($constructor === null) {
            return;
        }

        $unused = array_filter($constructor->params, fn (Param $parameter) => self::isUsedOnlyToDispatch($class, $parameter, $dispatches));

        if ($unused === []) {
            return;
        }

        $kept = array_values(array_filter($constructor->params, static fn (Param $parameter) => ! in_array($parameter, $unused, true)));
        $isEmptied = $kept === [] && ($constructor->stmts ?? []) === [];

        if ($isEmptied) {
            $class->stmts = array_values(array_filter($class->stmts, static fn (Stmt $each) => $each !== $constructor));

            return;
        }

        $constructor->params = $kept;
    }

    /**
     * Whether the promoted parameter is a dispatcher the class reads only to dispatch.
     *
     * @param  list<Node>  $dispatches
     */
    private static function isUsedOnlyToDispatch(Stmt\Class_ $class, Param $parameter, array $dispatches): bool
    {
        $property = $parameter->var instanceof Expr\Variable && is_string($parameter->var->name) ? $parameter->var->name : '';

        if ($parameter->flags === 0 || ! in_array($property, self::DISPATCHER_PROPERTIES, true)) {
            return false;
        }

        $reads = TreeFile::findIn($class->stmts, static fn (Node $node) => self::isThisProperty($node, $property));
        $dispatchReads = array_filter($dispatches, static fn (Node $call) => $call instanceof Expr\MethodCall
            && self::isThisProperty($call->var, $property));

        return count($reads) === count($dispatchReads);
    }

    private static function isThisProperty(Node $node, string $property): bool
    {
        return $node instanceof Expr\PropertyFetch
            && $node->var instanceof Expr\Variable
            && $node->var->name === 'this'
            && $node->name instanceof Identifier
            && $node->name->toString() === $property;
    }

    /**
     * Adds `use Generator;` when the file does not import it.
     */
    private static function importGenerator(TreeFile $file): void
    {
        $namespace = $file->nodesOf(Stmt\Namespace_::class)[0] ?? null;
        $statements = $namespace === null ? $file->statements : $namespace->stmts;
        $imports = array_values(array_filter($statements, static fn (Stmt $each) => $each instanceof Stmt\Use_));

        foreach ($imports as $import) {
            if (array_any($import->uses, static fn (UseItem $item) => $item->name->toString() === 'Generator')) {
                return;
            }
        }

        $use = new Stmt\Use_([new UseItem(new Name('Generator'))]);
        $position = $imports === [] ? 0 : array_search(end($imports), $statements, true) + 1;
        array_splice($statements, $position, 0, [$use]);

        if ($namespace === null) {
            $file->statements = $statements;

            return;
        }

        $namespace->stmts = $statements;
    }

    private static function note(TreeFile $file, string $message): void
    {
        fwrite(STDERR, "{$file->path}: {$message}\n");
    }

    // ----------[ Tests ]----------

    /**
     * A handler's own dispatch becomes a yield and its dispatcher goes, a method handle() calls that dispatches yields
     * from handle(), and a dispatch inside a closure stays for a hand fix; nothing is written.
     */
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            /**
             * @return list<ToolFixtureCase>
             */
            public function fixtures(): array
            {
                return [
                    new ToolFixtureCase(
                        'a dispatch in handle becomes a yield and the dispatcher goes',
                        new DispatchToYield(),
                        ['tests/Fixtures/RefactorTools/DispatchToYield/NoteHandler.php'],
                    ),
                    new ToolFixtureCase(
                        'a method handle calls yields and handle yields from it',
                        new DispatchToYield(),
                        ['tests/Fixtures/RefactorTools/DispatchToYield/AnnouncingHandler.php'],
                    ),
                    new ToolFixtureCase(
                        'a dispatch inside a closure is left for a hand fix',
                        new DispatchToYield(),
                        ['tests/Fixtures/RefactorTools/DispatchToYield/ClosureHandler.php'],
                    ),
                ];
            }
        };
    }
}
