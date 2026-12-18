<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Param;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Expression;
use PhpParser\PrettyPrinter\Standard;

/**
 * Reads the conditions the scopes of a model write out on their query, and finds a scope that writes out the whole
 * condition of another one instead of calling it.
 */
final readonly class ScopeConditionReader
{
    /**
     * The builder calls a condition is read from, by the operator each one tests with when it names none.
     */
    private const array CONDITION_CALLS = [
        'where' => '=',
        'whereNot' => '!=',
        'whereIn' => 'in',
        'whereNotIn' => 'not in',
        'whereNull' => 'is null',
        'whereNotNull' => 'is not null',
    ];

    /**
     * The text a value read from one of the scope's own parameters is written as.
     */
    private const string PARAMETER_VALUE = '<parameter>';

    /**
     * Each scope of the class that writes out the whole condition of another scope, against that scope; a scope that
     * tests exactly what an earlier one tests is a copy of it, and no other scope is held against it.
     *
     * @param  ClassLike  $type
     * @return list<RepeatedCondition>
     */
    public static function repeatsOf(ClassLike $type): array
    {
        $scopes = array_values(array_filter($type->getMethods(), ScopeMethodReader::isMarkedScope(...)));
        $conditions = array_map(self::conditionsOf(...), $scopes);
        $copies = self::copiesOf($conditions);
        $repeats = [];

        foreach ($conditions as $index => $scope) {
            foreach ($conditions as $secondIndex => $other) {
                $isCopy = $secondIndex < $index && $scope->isSameConditionAs($other);
                $isCandidate = $secondIndex !== $index && ! in_array($secondIndex, $copies, true);
                $isRepeat = $scope->writesOut($other) && ($isCopy || ! $scope->isSameConditionAs($other));

                if ($isCandidate && $isRepeat) {
                    $repeats[] = new RepeatedCondition($scope, $other, $isCopy);
                }
            }
        }

        return $repeats;
    }

    /**
     * The conditions a scope writes out on its query, each with the call that tests it.
     */
    public static function conditionsOf(ClassMethod $scope): ScopeConditionList
    {
        $parameters = array_values(array_map(self::parameterNameOf(...), $scope->params));
        $calls = [];
        $isWhole = true;

        foreach ((array) $scope->getStmts() as $statement) {
            $chain = $statement instanceof Expression ? self::queryCallsOf($statement->expr) : [];

            if ($chain === []) {
                $isWhole = false;
            }

            if (array_any($chain, self::isAlternative(...))) {
                return new ScopeConditionList($scope, [], false);
            }

            foreach ($chain as $call) {
                $condition = self::conditionOf($call, $parameters);

                if ($condition === null) {
                    $isWhole = false;
                } else {
                    $calls[$condition] ??= $call;
                }
            }
        }

        return new ScopeConditionList($scope, $calls, $isWhole);
    }

    /**
     * The calls of a chain made on the scope's query, first call first; none when the chain starts elsewhere.
     *
     * @param  Expr  $expression
     * @return list<MethodCall>
     */
    public static function queryCallsOf(Expr $expression): array
    {
        $calls = [];

        while ($expression instanceof MethodCall) {
            array_unshift($calls, $expression);

            $expression = $expression->var;
        }

        if (self::isQuery($expression)) {
            return $calls;
        }

        return [];
    }

    /**
     * Whether the expression is the scope's query itself.
     */
    public static function isQuery(Expr $expression): bool
    {
        return $expression instanceof Variable && $expression->name === 'query';
    }

    /**
     * Whether the call adds a condition that may hold in place of the others, such as orWhere: the scope's conditions
     * then do not all have to hold, and none of them can be read alone.
     */
    private static function isAlternative(MethodCall $call): bool
    {
        return $call->name instanceof Identifier && str_starts_with($call->name->toString(), 'or');
    }

    /**
     * The places of the scopes that test exactly what an earlier scope tests.
     *
     * @param  list<ScopeConditionList>  $conditions
     * @return list<int>
     */
    private static function copiesOf(array $conditions): array
    {
        $copies = [];

        foreach ($conditions as $index => $scope) {
            foreach (array_slice($conditions, 0, $index) as $previous) {
                if ($scope->isSameConditionAs($previous)) {
                    $copies[] = $index;

                    break;
                }
            }
        }

        return $copies;
    }

    /**
     * The condition one call tests, as column, operator and value; none for a call that is no plain condition.
     *
     * @param  MethodCall  $call
     * @param  list<string>  $parameters
     * @return string|null
     */
    private static function conditionOf(MethodCall $call, array $parameters): string|null
    {
        $method = $call->name instanceof Identifier ? $call->name->toString() : null;
        $arguments = $call->getArgs();
        $column = $arguments[0]->value ?? null;
        $isCondition = $method !== null && isset(self::CONDITION_CALLS[$method]) && $column instanceof String_;

        if (! $isCondition || $call->isPartialFunctionApplication() || count($arguments) > 3) {
            return null;
        }

        $values = [];

        foreach (array_slice($arguments, 1) as $argument) {
            $values[] = self::valueOf($argument, $parameters);
        }

        $operator = count($values) === 2 ? trim(array_shift($values), "'") : self::CONDITION_CALLS[$method];
        $value = implode(',', $values);

        return "{$column->value} {$operator} {$value}";
    }

    /**
     * The value an argument gives, written as code; a value read from one of the scope's parameters is written as one
     * mark, so two scopes that test a column against their own parameter read the same.
     *
     * @param  Arg  $argument
     * @param  list<string>  $parameters
     * @return string
     */
    private static function valueOf(Arg $argument, array $parameters): string
    {
        $isParameter = $argument->value instanceof Variable && in_array($argument->value->name, $parameters, true);

        if ($isParameter) {
            return self::PARAMETER_VALUE;
        }

        return new Standard()->prettyPrintExpr($argument->value);
    }

    /**
     * The name of a parameter of the scope.
     */
    private static function parameterNameOf(Param $parameter): string
    {
        if ($parameter->var instanceof Variable && is_string($parameter->var->name)) {
            return $parameter->var->name;
        }

        return 'query';
    }
}
