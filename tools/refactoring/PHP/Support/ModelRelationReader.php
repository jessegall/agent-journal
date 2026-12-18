<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use PhpParser\Node\Arg;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Return_;

/**
 * The plain relations a model class declares, read from its syntax tree: a method whose one statement returns
 * $this->belongsTo, hasMany, hasOne or belongsToMany of a named model. A relation narrowed further is not plain.
 */
final class ModelRelationReader
{
    /**
     * The relation kinds read.
     */
    public const array TYPES = [
        'belongsTo',
        'hasMany',
        'hasOne',
        'belongsToMany',
    ];

    /**
     * Each plain relation of the class: [method, kind, related class, string arguments after the class as written].
     *
     * @param  Class_  $class
     * @return list<array{string, string, string, list<string>}>
     */
    public static function of(Class_ $class): array
    {
        $found = [];

        foreach ($class->getMethods() as $method) {
            $call = self::relationCallOf($method);
            $type = $call?->name instanceof Identifier ? $call->name->toString() : '';
            $related = $call === null ? null : self::classArgumentOf($call);

            if ($call !== null && $related !== null && in_array($type, self::TYPES, true)) {
                $found[] = [
                    $method->name->toString(),
                    $type,
                    $related,
                    self::extraArgumentsOf($call),
                ];
            }
        }

        return $found;
    }

    /**
     * The $this->relation(...) call the method returns as it is, if its one statement returns one.
     */
    private static function relationCallOf(ClassMethod $method): MethodCall|null
    {
        $statements = $method->stmts ?? [];
        $only = count($statements) === 1 ? $statements[0] : null;
        $returned = $only instanceof Return_ ? $only->expr : null;

        $isSelfCall = $returned instanceof MethodCall && $returned->var instanceof Variable
            && $returned->var->name === 'this' && $returned->name instanceof Identifier;

        if ($isSelfCall) {
            return $returned;
        }

        return null;
    }

    /**
     * @param  MethodCall  $call
     * @return string|null
     */
    private static function classArgumentOf(MethodCall $call): string|null
    {
        $first = $call->isPartialFunctionApplication() ? null : ($call->getArgs()[0] ?? null);
        $value = $first instanceof Arg ? $first->value : null;
        $isClass = $value instanceof ClassConstFetch && $value->class instanceof Name;

        if ($isClass) {
            return CodebaseTree::resolvedNameOf($value->class);
        }

        return null;
    }

    /**
     * The string arguments after the related class, as they are written; one that is not a string is empty.
     *
     * @param  MethodCall  $call
     * @return list<string>
     */
    private static function extraArgumentsOf(MethodCall $call): array
    {
        $values = [];

        foreach (array_slice($call->getArgs(), 1) as $argument) {
            $values[] = $argument->value instanceof String_ ? $argument->value->value : '';
        }

        return $values;
    }
}
