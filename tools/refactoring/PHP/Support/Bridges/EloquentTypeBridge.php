<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support\Bridges;

use Override;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\TypeFamilyIndex;

/**
 * Laravel's Eloquent: query() on a model gives a query builder, whose calls reach the builder and the model's scopes,
 * never a method of another class of the same name.
 */
final readonly class EloquentTypeBridge implements TypeBridge
{
    /**
     * The base of every Eloquent model.
     */
    public const string MODEL_BASE = 'Illuminate\\Database\\Eloquent\\Model';

    /**
     * The query builder a model's query() gives.
     */
    public const string BUILDER = 'Illuminate\\Database\\Eloquent\\Builder';

    /**
     * The static method that starts a query of a model.
     */
    public const string QUERY_METHOD = 'query';

    /**
     * The builder and collection calls that keep the models a query reads, so a loop over them gets the model.
     */
    private const array KEEPING_METHODS = [
        'get',
        'all',
        'load',
        'loadMissing',
        'lockForUpdate',
        'values',
        'filter',
        'reject',
        'sortBy',
        'sortByDesc',
        'unique',
        'reverse',
    ];

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function typeOf(Expr $value, TypeFamilyIndex $types): string|null
    {
        if (self::queriedModelOf($value, $types) === null) {
            return null;
        }

        return self::BUILDER;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function elementTypeOf(Expr $value, TypeFamilyIndex $types): string|null
    {
        $current = $value;

        while ($current instanceof MethodCall && $current->name instanceof Identifier && in_array($current->name->toString(), self::KEEPING_METHODS, true)) {
            $current = $current->var;
        }

        if ($current === $value) {
            return null;
        }

        return self::queriedModelOf($current, $types);
    }

    /**
     * The model the value starts a query of with query(), none for any other value.
     */
    private static function queriedModelOf(Expr $value, TypeFamilyIndex $types): string|null
    {
        $isQueryMethod = $value instanceof StaticCall && $value->name instanceof Identifier && $value->name->toString() === self::QUERY_METHOD;
        $className = $isQueryMethod && $value->class instanceof Name && ! $value->class->isSpecialClassName() ? CodebaseTree::resolvedNameOf($value->class) : null;

        if ($className !== null && $types->isBelow($className, self::MODEL_BASE)) {
            return $className;
        }

        return null;
    }
}
