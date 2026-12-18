<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\ArgPlaceholder;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\ArrowFunction;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Param;
use Tests\Support\ScanCache\NodeIndex;

/**
 * Finds arrow functions that only pass their parameters on to one call, each once and in order, beside plain values:
 * the call with ? in place of each parameter says the same, or the call with ... when it takes only the parameters.
 */
final class ForwardingClosureReader
{
    /**
     * The methods of a library that reads the code of the closure it is handed, so a closure given to them stays.
     */
    private const array SOURCE_READING_CALLS = [
        'providedVisitorHook',
        'connectedVisitorHook',
    ];

    /**
     * Each such arrow function, with the call that replaces it.
     *
     * @param  Node|array<Node>  $nodes
     * @return list<array{ArrowFunction, FuncCall|MethodCall|StaticCall}>
     */
    public static function closuresIn(Node|array $nodes): array
    {
        $found = [];

        foreach (NodeIndex::findInstanceOf($nodes, ArrowFunction::class) as $closure) {
            $call = self::partialCallOf($closure);

            if ($call !== null && ! self::isReadAsSource($closure)) {
                $found[] = [
                    $closure,
                    $call,
                ];
            }
        }

        return $found;
    }

    /**
     * Whether the closure is handed to a call whose library reads the closure's own code, such as the TypeScript
     * transformer's visitor hooks: a partial call has no code of its own to read.
     */
    private static function isReadAsSource(ArrowFunction $closure): bool
    {
        $argument = $closure->getAttribute('parent');
        $call = $argument instanceof Arg ? $argument->getAttribute('parent') : null;
        $name = $call instanceof MethodCall && $call->name instanceof Identifier ? $call->name->toString() : null;

        return in_array($name, self::SOURCE_READING_CALLS, true);
    }

    /**
     * Whether the closure stands inside another arrow function and its call reads a variable of that one: PHP does not
     * capture a variable that only a partial call reads, so the closure stays.
     *
     * @param  ArrowFunction  $closure
     * @param  Node  $call
     * @param  list<string>  $names
     * @return bool
     */
    private static function readsOuterVariableInArrowFunction(ArrowFunction $closure, Node $call, array $names): bool
    {
        $isNested = false;

        for ($parent = $closure->getAttribute('parent'); $parent instanceof Node; $parent = $parent->getAttribute('parent')) {
            $isNested = $isNested || $parent instanceof ArrowFunction;
        }

        foreach (NodeIndex::findInstanceOf([$call], Variable::class) as $variable) {
            $isOuter = is_string($variable->name) && $variable->name !== 'this' && ! in_array($variable->name, $names, true);

            if ($isNested && $isOuter) {
                return true;
            }
        }

        return false;
    }

    /**
     * The call that says what the arrow function says, or none.
     */
    private static function partialCallOf(ArrowFunction $closure): FuncCall|MethodCall|StaticCall|null
    {
        $call = $closure->expr;
        $names = self::parameterNamesOf($closure->params);

        if (! $call instanceof FuncCall && ! $call instanceof MethodCall && ! $call instanceof StaticCall) {
            return null;
        }

        if ($names === null || $names === [] || $call->isPartialFunctionApplication() || ! self::isPlainReceiver($call, $names)) {
            return null;
        }

        if (self::readsOuterVariableInArrowFunction($closure, $call, $names)) {
            return null;
        }

        $arguments = [];
        $next = 0;

        foreach ($call->args as $argument) {
            if (! $argument instanceof Arg || $argument->unpack || $argument->byRef || $argument->name !== null) {
                return null;
            }

            $read = self::readNames($argument->value, $names);
            $isNextParameter = $argument->value instanceof Variable && ($names[$next] ?? null) === $argument->value->name;

            if ($isNextParameter) {
                $arguments[] = new ArgPlaceholder();

                $next++;

                continue;
            }

            if ($read !== [] || ! self::isPlain($argument->value)) {
                return null;
            }

            $arguments[] = $argument;
        }

        if ($next !== count($names)) {
            return null;
        }

        $replacement = clone $call;

        $replacement->args = $arguments;

        return $replacement;
    }

    /**
     * The names of plain parameters, or none when one is taken by reference, is variadic or has a default.
     *
     * @param  array<Param>  $parameters
     * @return list<string>|null
     */
    private static function parameterNamesOf(array $parameters): array|null
    {
        $names = [];

        foreach ($parameters as $parameter) {
            $isPlain = ! $parameter->byRef && ! $parameter->variadic && $parameter->default === null
                && $parameter->var instanceof Variable && is_string($parameter->var->name);

            if (! $isPlain) {
                return null;
            }

            $names[] = $parameter->var->name;
        }

        return $names;
    }

    /**
     * Whether the call's receiver and name are read the same when the call is made as when the closure was: a named
     * function, a class, or a variable or its property that is no parameter of the closure.
     *
     * @param  FuncCall|MethodCall|StaticCall  $call
     * @param  list<string>  $names
     * @return bool
     */
    private static function isPlainReceiver(FuncCall|MethodCall|StaticCall $call, array $names): bool
    {
        $receiver = match (true) {
            $call instanceof MethodCall => $call->var,
            $call instanceof StaticCall => $call->class,
            default => $call->name,
        };

        $isPlain = $receiver instanceof Node\Name || $receiver instanceof Variable
            || ($receiver instanceof Expr\PropertyFetch && $receiver->var instanceof Variable);

        $isNamed = $call->name instanceof Identifier || $call->name instanceof Node\Name;

        return $isPlain && $isNamed && self::readNames($receiver, $names) === [];
    }

    /**
     * The parameters the nodes read.
     *
     * @param  Node|array<mixed>  $nodes
     * @param  list<string>  $names
     * @return list<Variable>
     */
    private static function readNames(Node|array $nodes, array $names): array
    {
        $nodes = is_array($nodes) ? array_values(array_filter($nodes, static fn (mixed $node): bool => $node instanceof Node)) : $nodes;

        $variables = NodeIndex::findInstanceOf($nodes, Variable::class);

        return array_values(array_filter($variables, static fn (Variable $variable): bool => in_array($variable->name, $names, true)));
    }

    /**
     * Whether the value is the same whenever it is read: a variable, a property of one, a constant or a literal.
     */
    private static function isPlain(Expr $value): bool
    {
        return $value instanceof Variable
            || ($value instanceof Expr\PropertyFetch && $value->var instanceof Variable)
            || $value instanceof Expr\ConstFetch
            || $value instanceof Expr\ClassConstFetch
            || $value instanceof Node\Scalar;
    }
}
