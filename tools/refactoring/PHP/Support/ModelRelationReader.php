<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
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
     * Each plain relation of the class: [method, kind, related class, string arguments after the class as written, by
     * their place after it].
     *
     * @param  Class_  $class
     * @return list<array{string, string, string, array<int, string>}>
     */
    public static function of(Class_ $class): array
    {
        $found = [];

        foreach ($class->getMethods() as $method) {
            foreach (self::relationOf($method) as $relation) {
                $found[] = $relation;
            }
        }

        return $found;
    }

    /**
     * The method's plain relation: [method, kind, related class, string arguments after the class as written]; none
     * for a method that returns no plain relation.
     *
     * @param  ClassMethod  $method
     * @return Option<array{string, string, string, array<int, string>}>
     */
    private static function relationOf(ClassMethod $method): Option
    {
        $call = self::relationCallOf($method);

        if ($call === null || ! $call->name instanceof Identifier) {
            return new None();
        }

        $type = $call->name->toString();
        $related = self::classArgumentOf($call);

        if ($related === null || ! in_array($type, self::TYPES, true)) {
            return new None();
        }

        return new Some([
            $method->name->toString(),
            $type,
            $related,
            self::extraArgumentsOf($call),
        ]);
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
     * The string arguments after the related class, as they are written, by their place after it; one that is not a
     * string is left out.
     *
     * @param  MethodCall  $call
     * @return array<int, string>
     */
    private static function extraArgumentsOf(MethodCall $call): array
    {
        $values = [];

        foreach (array_slice($call->getArgs(), 1) as $place => $argument) {
            if ($argument->value instanceof String_) {
                $values[$place] = $argument->value->value;
            }
        }

        return $values;
    }
}
