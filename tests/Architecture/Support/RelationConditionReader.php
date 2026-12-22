<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Return_;

/**
 * Reads the builder conditions a model's relation chains on the relation, such as ->where('status', Status::Running),
 * which belong in scopes of the related model.
 */
final class RelationConditionReader
{
    /**
     * The methods of a model that make a relation.
     */
    private const array RELATION_MAKERS = [
        'hasMany',
        'hasOne',
        'belongsTo',
        'belongsToMany',
        'hasManyThrough',
        'hasOneThrough',
        'morphMany',
        'morphOne',
    ];

    /**
     * Each relation of the class that chains a builder condition, on a relation maker or on another relation of the class,
     * with the related class and its conditions in order.
     *
     * @param  Class_  $class
     * @return list<array{method: ClassMethod, related: string, conditions: list<MethodCall>}>
     */
    public static function relationsIn(Class_ $class): array
    {
        $found = [];

        foreach ($class->getMethods() as $method) {
            $chain = self::returnedChainOf($method);
            $conditions = [];

            while ($chain instanceof MethodCall && self::relatedOfStart($chain, $class) === '') {
                array_unshift($conditions, $chain);

                $chain = $chain->var;
            }

            $related = $chain instanceof MethodCall ? self::relatedOfStart($chain, $class) : '';

            if ($conditions !== [] && $related !== '') {
                $found[] = [
                    'method' => $method,
                    'related' => $related,
                    'conditions' => $conditions,
                ];
            }
        }

        return $found;
    }

    /**
     * The full name of the class a relation method relates to, read from its one return; empty for any other method.
     */
    public static function relatedOf(ClassMethod $method): string
    {
        return self::relatedOfChain(self::returnedChainOf($method));
    }

    /**
     * The full name of the class a chain relates to when it starts at $this->hasMany(...) or another relation maker;
     * empty when it starts elsewhere.
     */
    public static function relatedOfChain(Expr|null $chain = null): string
    {
        while ($chain instanceof MethodCall && ! self::isRelationCall($chain)) {
            $chain = $chain->var;
        }

        if ($chain instanceof MethodCall) {
            return self::relatedClassOf($chain);
        }

        return '';
    }

    /**
     * The full name of the class a relation relates to when its chain starts at the call: a relation maker, or another
     * relation of the class; empty for any other call.
     */
    private static function relatedOfStart(MethodCall $call, Class_ $class): string
    {
        if (self::isRelationCall($call)) {
            return self::relatedClassOf($call);
        }

        $isInstanceCall = $call->var instanceof Variable && $call->var->name === 'this' && $call->name instanceof Identifier;
        $relation = $isInstanceCall ? $class->getMethod($call->name->toString()) : null;

        if ($relation === null) {
            return '';
        }

        return self::relatedOf($relation);
    }

    /**
     * The scope a condition becomes: its name, the column, the operator, the value, and the type of the parameter it
     * takes, empty when it takes none; none for a condition no scope name follows from.
     *
     * @param  MethodCall  $condition
     * @param  ClassMethod  $relation
     * @return array{name: string, column: string, operator: string, value: Expr, parameterType: string}|null
     */
    public static function scopeOf(MethodCall $condition, ClassMethod $relation): array|null
    {
        $arguments = $condition->args;
        $count = count($arguments);

        $isNotNull = $condition->name instanceof Identifier && $condition->name->toString() === 'whereNotNull' && $count === 1
            && $arguments[0] instanceof Arg && $arguments[0]->value instanceof String_;

        if ($isNotNull) {
            $column = $arguments[0]->value->value;

            return self::scope('with'.self::studly($column), $column, 'not null', $arguments[0]->value, '');
        }

        $isWhere = $condition->name instanceof Identifier && $condition->name->toString() === 'where' && ($count === 2 || $count === 3)
            && $arguments[0] instanceof Arg && $arguments[0]->value instanceof String_;

        $last = $arguments[$count - 1] ?? null;
        $operator = $count === 3 && $arguments[1] instanceof Arg && $arguments[1]->value instanceof String_ ? $arguments[1]->value->value : '=';

        if (! $isWhere || ! $last instanceof Arg || ! in_array($operator, ['=', '!=', '<>'], true)) {
            return null;
        }

        $column = $arguments[0]->value->value;
        $value = $last->value;
        $isEqual = $operator === '=';

        if ($value instanceof ClassConstFetch && $value->name instanceof Identifier && $value->name->toString() !== 'class') {
            $case = $value->name->toString();

            return self::scope($isEqual ? lcfirst($case) : 'not'.$case, $column, $operator, $value, '');
        }

        if ($isEqual && $value instanceof ConstFetch && $value->name->toLowerString() === 'true') {
            $flag = str_starts_with($column, 'is_') ? substr($column, 3) : $column;

            return self::scope(lcfirst(self::studly($flag)), $column, $operator, $value, '');
        }

        $type = $value instanceof Variable && is_string($value->name) ? self::parameterTypeOf($relation, $value->name) : '';

        if (! $isEqual || $type === '') {
            return null;
        }

        $name = str_ends_with($column, '_id') ? 'for'.self::studly(substr($column, 0, -3)) : 'with'.self::studly($column);

        return self::scope($name, $column, $operator, $value, $type);
    }

    /**
     * A scope's shape.
     *
     * @param  string  $name
     * @param  string  $column
     * @param  string  $operator
     * @param  Expr  $value
     * @param  string  $parameterType
     * @return array{name: string, column: string, operator: string, value: Expr, parameterType: string}
     */
    private static function scope(
        string $name,
        string $column,
        string $operator,
        Expr $value,
        string $parameterType,
    ): array {
        return [
            'name' => $name,
            'column' => $column,
            'operator' => $operator,
            'value' => $value,
            'parameterType' => $parameterType,
        ];
    }

    /**
     * The words of a snake case name joined in studly case.
     */
    private static function studly(string $name): string
    {
        return str_replace(' ', '', ucwords(str_replace('_', ' ', $name)));
    }

    /**
     * The type of the method's parameter of that name as written, when it is a plain type; empty otherwise.
     */
    private static function parameterTypeOf(ClassMethod $method, string $name): string
    {
        foreach ($method->params as $parameter) {
            $isNamed = $parameter->var instanceof Variable && $parameter->var->name === $name;
            $type = $parameter->type;

            if ($isNamed && ($type instanceof Identifier || $type instanceof Name)) {
                return $type->toString();
            }
        }

        return '';
    }

    /**
     * The value the method's one statement returns; null for a method that does more.
     */
    private static function returnedChainOf(ClassMethod $method): Expr|null
    {
        $only = count($method->stmts ?? []) === 1 ? $method->stmts[0] : null;

        if ($only instanceof Return_) {
            return $only->expr;
        }

        return null;
    }

    /**
     * Whether the call is $this->hasMany(...) or another relation maker.
     */
    private static function isRelationCall(MethodCall $call): bool
    {
        return $call->var instanceof Variable && $call->var->name === 'this' && $call->name instanceof Identifier
            && in_array($call->name->toString(), self::RELATION_MAKERS, true);
    }

    /**
     * The full name of the class the relation maker names first, or empty.
     */
    private static function relatedClassOf(MethodCall $relationCall): string
    {
        $first = $relationCall->args[0] ?? null;
        $class = $first instanceof Arg && $first->value instanceof ClassConstFetch ? $first->value->class : null;

        if (! $class instanceof Name) {
            return '';
        }

        $resolved = $class->getAttribute('resolvedName', $class);

        if ($resolved instanceof Name) {
            return $resolved->toString();
        }

        return $class->toString();
    }
}
