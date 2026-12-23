<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\CallLike;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\InterpolatedStringPart;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Scalar\InterpolatedString;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Support\ScanCache\NodeIndex;

/**
 * Reads what a class names that some domain owns: the keys it gives to a call, and its names that may hold an id.
 */
final readonly class OwnedNameReader
{
    /**
     * What the first argument of each call names.
     */
    private const array KEY_CALLS = [
        'route' => 'route',
        '__' => 'text',
        'trans_choice' => 'text',
        'valueOf' => 'setting',
        'numberOf' => 'setting',
        'textOf' => 'setting',
        'switchOf' => 'setting',
        'listOf' => 'setting',
        'isOn' => 'setting',
        'table' => 'table',
        'from' => 'table',
        'join' => 'table',
        'leftJoin' => 'table',
        'rightJoin' => 'table',
        'crossJoin' => 'table',
    ];

    /**
     * The keys written out in the calls below the node, each with what it is a key of and its line.
     *
     * @param  Node  $node
     * @return list<array{type: string, key: string, line: int}>
     */
    public static function keysIn(Node $node): array
    {
        $keys = [];

        foreach (NodeIndex::findInstanceOf($node, CallLike::class) as $call) {
            $type = self::KEY_CALLS[self::nameOf($call)] ?? '';
            $key = $type === '' ? '' : self::firstTextOf($call);

            if ($key !== '') {
                $keys[] = [
                    'type' => $type,
                    'key' => $key,
                    'line' => $call->getStartLine(),
                ];
            }
        }

        return $keys;
    }

    /**
     * The names of the class's methods, parameters and variables, by their line.
     *
     * @param  ClassLike  $class
     * @return array<int, list<string>>
     */
    public static function localNamesOf(ClassLike $class): array
    {
        $names = [];

        foreach (NodeIndex::findInstanceOf($class, ClassMethod::class) as $method) {
            $names[$method->name->getStartLine()][] = $method->name->toString();
        }

        $parameters = array_filter(
            NodeIndex::findInstanceOf($class, Param::class),
            static fn (Param $parameter): bool => $parameter->flags === 0,
        );

        $variables = [
            ...array_map(static fn (Param $parameter): Node => $parameter->var, array_values($parameters)),
            ...NodeIndex::findInstanceOf(self::bodiesOf($class), Variable::class),
        ];

        foreach ($variables as $variable) {
            if ($variable instanceof Variable && is_string($variable->name)) {
                $names[$variable->getStartLine()][] = $variable->name;
            }
        }

        return $names;
    }

    /**
     * The statements of every method of the class.
     *
     * @param  ClassLike  $class
     * @return list<Node>
     */
    private static function bodiesOf(ClassLike $class): array
    {
        $bodies = array_map(static fn (ClassMethod $method): array => $method->stmts ?? [], $class->getMethods());

        return array_values(array_merge([], ...$bodies));
    }

    /**
     * The name of the function or method called, empty when it is worked out.
     */
    private static function nameOf(CallLike $call): string
    {
        $isNamed = $call instanceof FuncCall || $call instanceof MethodCall || $call instanceof StaticCall;
        $name = $isNamed ? $call->name : null;

        if ($name instanceof Name || $name instanceof Identifier) {
            return $name->toString();
        }

        return '';
    }

    /**
     * The text a call is given first, up to its first value; empty when it is given none.
     */
    private static function firstTextOf(CallLike $call): string
    {
        $argument = $call->getRawArgs()[0] ?? null;
        $value = $argument instanceof Arg ? $argument->value : null;

        if ($value instanceof InterpolatedString) {
            $value = $value->parts[0] ?? null;
        }

        if ($value instanceof String_ || $value instanceof InterpolatedStringPart) {
            return $value->value;
        }

        return '';
    }
}
