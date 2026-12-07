<?php

declare(strict_types=1);

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Expression;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\RefactoringTool;
use Tools\Refactoring\SourceEdit;

/**
 * Fixes what BusDispatchTest finds.
 *
 * Turns a handler's, listener's or state's own dispatch of a fact or a command into a yield: handle() yields it and
 * returns a Generator, a method handle() calls is yielded from, and the dispatcher it no longer uses leaves the
 * constructor with its import. What it cannot turn is listed for a hand fix.
 *
 *   php tools/refactoring/dispatch-to-yield.php [--apply] <file or folder>...
 */

require __DIR__.'/../../vendor/autoload.php';

final class DispatchYieldFixer extends RefactoringTool
{
    private const array DISPATCHER_PROPERTIES = [
        'events',
        'dispatcher',
        'bus',
        'commands',
    ];

    protected function editsOf(ParsedFile $file): array
    {
        $class = new NodeFinder()->findFirstInstanceOf($file->statements, Class_::class);
        $dispatches = $class === null ? [] : $this->dispatchesIn($class);

        if ($dispatches === []) {
            return [];
        }

        $handle = $class->getMethod('handle');

        if ($handle === null) {
            $this->leaveForHand($file, 'it dispatches but has no handle() to yield from');

            return [];
        }

        $yieldEdits = $this->yieldEdits($file, $class, $handle);

        if ($yieldEdits === []) {
            return [];
        }

        return [
            ...$yieldEdits,
            ...$this->dispatcherEdits($file, $class, $dispatches),
            ...$this->importEdits($file, 'Generator'),
        ];
    }

    /**
     * Every dispatch call of the class.
     *
     * @return list<MethodCall|StaticCall|FuncCall>
     */
    private function dispatchesIn(Class_ $class): array
    {
        $calls = new NodeFinder()->find($class->stmts, $this->isDispatch(...));

        return array_values(array_filter($calls, static fn (Node $node) => $node instanceof MethodCall
            || $node instanceof StaticCall
            || $node instanceof FuncCall));
    }

    private function isDispatch(Node $node): bool
    {
        if ($node instanceof FuncCall) {
            return $node->name instanceof Name && $node->name->toString() === 'event';
        }

        if ($node instanceof StaticCall) {
            $isFacade = $node->class instanceof Name && in_array($node->class->getLast(), ['Event', 'Bus'], true);

            return $isFacade && $this->isNamed($node->name, 'dispatch');
        }

        if (! $node instanceof MethodCall || ! $this->isNamed($node->name, 'dispatch')) {
            return false;
        }

        return $this->dispatcherProperty($node->var) !== null;
    }

    private function dispatcherProperty(Node $receiver): string|null
    {
        $isClassProperty = $receiver instanceof PropertyFetch
            && $receiver->var instanceof Variable
            && $receiver->var->name === 'this'
            && $receiver->name instanceof Identifier;

        if (! $isClassProperty || ! in_array($receiver->name->toString(), self::DISPATCHER_PROPERTIES, true)) {
            return null;
        }

        return $receiver->name->toString();
    }

    private function isNamed(Node $name, string $expected): bool
    {
        return $name instanceof Identifier && $name->toString() === $expected;
    }

    /**
     * The yields in place of the dispatches, with the calls and return types they need.
     *
     * @return list<SourceEdit>
     */
    private function yieldEdits(ParsedFile $file, Class_ $class, ClassMethod $handle): array
    {
        $edits = [];
        $yieldingMethods = [];

        foreach ($class->getMethods() as $method) {
            $statements = $this->dispatchStatementsIn($file, $method);

            if ($statements === []) {
                continue;
            }

            $yieldingMethods[] = $method;

            foreach ($statements as $statement) {
                $edits[] = $this->yieldEdit($file, $statement);
            }

            $edits = [
                ...$edits,
                ...$this->returnTypeEdits($file, $method),
            ];

            if ($method !== $handle) {
                $edits = [
                    ...$edits,
                    ...$this->yieldFromEdits($file, $handle, $method),
                ];
            }
        }

        if ($yieldingMethods !== [] && ! in_array($handle, $yieldingMethods, true)) {
            $edits = [
                ...$edits,
                ...$this->returnTypeEdits($file, $handle),
            ];
        }

        return $edits;
    }

    /**
     * The statements of the method that are a dispatch alone, outside any closure; any other dispatch is noted.
     *
     * @return list<Expression>
     */
    private function dispatchStatementsIn(ParsedFile $file, ClassMethod $method): array
    {
        $statements = [];

        foreach (new NodeFinder()->find($method->stmts ?? [], $this->isDispatch(...)) as $call) {
            $statement = $call->getAttribute('parent');
            $isStatement = $statement instanceof Expression && ! $this->isInClosure($statement, $method);

            if (! $isStatement) {
                $this->leaveForHand($file, "{$method->name}() dispatches inside an expression or a closure");

                continue;
            }

            $statements[] = $statement;
        }

        return $statements;
    }

    private function isInClosure(Node $node, ClassMethod $method): bool
    {
        for ($parent = $node->getAttribute('parent'); $parent !== $method; $parent = $parent->getAttribute('parent')) {
            if ($parent instanceof Closure) {
                return true;
            }
        }

        return false;
    }

    private function yieldEdit(ParsedFile $file, Expression $statement): SourceEdit
    {
        $call = $statement->expr;
        $argument = $call instanceof MethodCall || $call instanceof StaticCall || $call instanceof FuncCall
            ? $call->getArgs()[0]
            : throw new LogicException('A dispatch statement holds a call.');
        $length = $argument->getEndFilePos() - $argument->getStartFilePos() + 1;
        $fact = substr($file->code, $argument->getStartFilePos(), $length);

        return SourceEdit::replacing($statement, "yield {$fact};");
    }

    /**
     * The calls of handle() to a method that now yields, made `yield from`; another call is noted.
     *
     * @return list<SourceEdit>
     */
    private function yieldFromEdits(ParsedFile $file, ClassMethod $handle, ClassMethod $method): array
    {
        $name = $method->name->toString();
        $calls = new NodeFinder()->find($handle->stmts ?? [], fn (Node $node) => $node instanceof MethodCall
            && $node->var instanceof Variable
            && $node->var->name === 'this'
            && $this->isNamed($node->name, $name));
        $edits = [];

        $this->leaveForHand($file, "{$name}() now yields: move its yield into handle()");

        foreach ($calls as $call) {
            if (! $call->getAttribute('parent') instanceof Expression) {
                $this->leaveForHand($file, "handle() uses what {$name}() returns");

                continue;
            }

            $edits[] = SourceEdit::inserting($call->getStartFilePos(), 'yield from ');
        }

        return $edits;
    }

    /**
     * The edit that makes a void method return a Generator; another return type is noted.
     *
     * @return list<SourceEdit>
     */
    private function returnTypeEdits(ParsedFile $file, ClassMethod $method): array
    {
        $type = $method->returnType;

        if ($type instanceof Identifier && $type->toString() === 'void') {
            return [SourceEdit::replacing($type, 'Generator')];
        }

        if (! $type instanceof Name || $type->getLast() !== 'Generator') {
            $this->leaveForHand($file, "{$method->name}() returns a value: return it from the generator by hand");

            return [];
        }

        if (str_contains((string) $method->getDocComment()?->getText(), '@return Generator<')) {
            $this->leaveForHand($file, "{$method->name}() has a Generator type: add the yielded fact to its @return");
        }

        return [];
    }

    /**
     * The edits that take out each dispatcher property used only to dispatch, with its import, and the constructor
     * when nothing else is left in it.
     *
     * @param  list<MethodCall|StaticCall|FuncCall>  $dispatches
     * @return list<SourceEdit>
     */
    private function dispatcherEdits(ParsedFile $file, Class_ $class, array $dispatches): array
    {
        $constructor = $class->getMethod('__construct');
        $unused = array_values(array_filter(
            $constructor->params ?? [],
            fn (Param $parameter) => $this->isUsedOnlyToDispatch($class, $parameter, $dispatches),
        ));

        if ($unused === []) {
            return [];
        }

        $isEmptied = count($unused) === count($constructor->params) && ($constructor->stmts ?? []) === [];
        $edits = $isEmptied
            ? [SourceEdit::removingMember($file->code, $constructor)]
            : array_map(fn (Param $parameter) => SourceEdit::removingLinesOf($file->code, $parameter), $unused);

        foreach ($unused as $parameter) {
            $type = $parameter->type instanceof Name ? $parameter->type->toString() : '';
            $edits = [
                ...$edits,
                ...$this->unusedImportEdits($file, $type, $isEmptied ? [$constructor] : $unused),
            ];
        }

        return $edits;
    }

    /**
     * Whether the promoted parameter is a dispatcher the class reads only to dispatch.
     *
     * @param  list<MethodCall|StaticCall|FuncCall>  $dispatches
     */
    private function isUsedOnlyToDispatch(Class_ $class, Param $parameter, array $dispatches): bool
    {
        $property = $parameter->var instanceof Variable && is_string($parameter->var->name) ? $parameter->var->name : '';

        if ($parameter->flags === 0 || ! in_array($property, self::DISPATCHER_PROPERTIES, true)) {
            return false;
        }

        $reads = new NodeFinder()->find($class->stmts, fn (Node $node) => $this->dispatcherProperty($node) === $property);
        $dispatchReads = array_filter($dispatches, fn (Expr $call) => $call instanceof MethodCall
            && $this->dispatcherProperty($call->var) === $property);

        return count($reads) === count($dispatchReads);
    }
}

exit(new DispatchYieldFixer()->run($argv));
