<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Stmt;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Expression;
use Tests\Support\ScanCache\NodeIndex;

/**
 * Finds the runs of statements in a class that repeat, whole and in order, the body of one of its private methods, with
 * the method's parameters filled by plain values at that place, so the run can call the method instead. A method
 * whose whole body is such a run is a twin, which does not count.
 */
final class MethodBodyRunFinder
{
    /**
     * The fewest statements a body has for a run of it to count.
     */
    private const int FEWEST_STATEMENTS = 2;

    /**
     * Every such run in the class.
     *
     * @param  Class_  $class
     * @return list<MethodBodyRun>
     */
    public static function runsOf(Class_ $class): array
    {
        $runs = [];

        foreach ($class->getMethods() as $method) {
            if (! $method->isPrivate() || ! self::isCallableBody($method)) {
                continue;
            }

            foreach ($class->getMethods() as $host) {
                $isReachable = $host !== $method && ($method->isStatic() || ! $host->isStatic());

                if ($isReachable) {
                    array_push($runs, ...self::runsIn($host, $method));
                }
            }
        }

        return $runs;
    }

    /**
     * Whether the method's body is a run worth calling: two or more plain statements and parameters taken by value.
     */
    private static function isCallableBody(ClassMethod $method): bool
    {
        $statements = $method->stmts ?? [];
        $isPlain = array_all($statements, static fn (Stmt $statement): bool => $statement instanceof Expression);
        $isByValue = array_all(
            $method->params,
            static fn (Node\Param $parameter): bool => ! $parameter->byRef && ! $parameter->variadic,
        );

        return count($statements) >= self::FEWEST_STATEMENTS && $isPlain && $isByValue;
    }

    /**
     * The runs of the method's body in every statement list of the host.
     *
     * @param  ClassMethod  $host
     * @param  ClassMethod  $method
     * @return list<MethodBodyRun>
     */
    private static function runsIn(ClassMethod $host, ClassMethod $method): array
    {
        $runs = [];
        $body = array_values($method->stmts ?? []);

        foreach (self::statementListsOf($host) as $position => $statements) {
            $statements = array_values($statements);
            $last = count($statements) - count($body);

            for ($start = 0; $start <= $last; $start++) {
                $candidate = array_slice($statements, $start, count($body));
                $arguments = self::argumentsOf($method, $body, $candidate);

                $isWholeHost = $position === 0 && count($candidate) === count($statements);

                if ($arguments !== null && ! $isWholeHost) {
                    $runs[] = new MethodBodyRun(
                        $host->name->toString(),
                        $candidate,
                        $method->name->toString(),
                        $method->isStatic(),
                        $arguments,
                    );

                    $start += count($body) - 1;
                }
            }
        }

        return $runs;
    }

    /**
     * Every list of statements in the method: its body and the body of each block in it.
     *
     * @param  ClassMethod  $host
     * @return list<array<Stmt>>
     */
    public static function statementListsOf(ClassMethod $host): array
    {
        $lists = [$host->stmts ?? []];

        foreach (NodeIndex::findInstanceOf($host->stmts ?? [], Stmt::class) as $node) {
            $inner = $node->stmts ?? null;

            if (is_array($inner)) {
                $lists[] = $inner;
            }
        }

        return $lists;
    }

    /**
     * The values the candidate gives the method's parameters, in their order; none when it is no copy of the body, or
     * gives a parameter used twice a value that is not plain.
     *
     * @param  ClassMethod  $method
     * @param  list<Stmt>  $body
     * @param  list<Stmt>  $candidate
     * @return list<Expr>|null
     */
    private static function argumentsOf(ClassMethod $method, array $body, array $candidate): array|null
    {
        $parameters = array_values(array_map(self::parameterNameOf(...), $method->params));
        $bound = [];
        $uses = [];

        foreach ($body as $index => $statement) {
            if (! self::matches($statement, $candidate[$index], $parameters, $bound, $uses)) {
                return null;
            }
        }

        $arguments = [];

        foreach ($parameters as $parameter) {
            $value = $bound[$parameter] ?? null;
            $isSafe = $value !== null && (($uses[$parameter] ?? 0) === 1 || self::isPlain($value));

            if (! $isSafe) {
                return null;
            }

            $arguments[] = $value;
        }

        return $arguments;
    }

    /**
     * The name of the parameter's variable.
     */
    private static function parameterNameOf(Node\Param $parameter): string
    {
        if ($parameter->var instanceof Variable && is_string($parameter->var->name)) {
            return $parameter->var->name;
        }

        return '';
    }

    /**
     * Whether the node of the run has the shape of the body's node, binding each parameter of the body to the value
     * it stands for, the same value wherever it stands.
     *
     * @param  mixed  $pattern
     * @param  mixed  $node
     * @param  list<string>  $parameters
     * @param  array<string, Expr>  $bound
     * @param  array<string, int>  $uses
     * @return bool
     */
    private static function matches(mixed $pattern, mixed $node, array $parameters, array &$bound, array &$uses): bool
    {
        $isParameter = $pattern instanceof Variable && is_string($pattern->name) && in_array($pattern->name, $parameters, true);

        if ($isParameter) {
            return self::bind($pattern->name, $node, $bound, $uses);
        }

        if (is_array($pattern)) {
            return is_array($node)
                && count($pattern) === count($node)
                && self::matchesAll($pattern, $node, $parameters, $bound, $uses);
        }

        if (! $pattern instanceof Node) {
            return $pattern === $node;
        }

        if (! $node instanceof Node || $pattern::class !== $node::class) {
            return false;
        }

        foreach ($pattern->getSubNodeNames() as $name) {
            if (! self::matches($pattern->{$name}, $node->{$name}, $parameters, $bound, $uses)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Whether each item of the run's list has the shape of the body's item at its place.
     *
     * @param  array<mixed>  $patterns
     * @param  array<mixed>  $nodes
     * @param  list<string>  $parameters
     * @param  array<string, Expr>  $bound
     * @param  array<string, int>  $uses
     * @return bool
     */
    private static function matchesAll(
        array $patterns,
        array $nodes,
        array $parameters,
        array &$bound,
        array &$uses,
    ): bool {
        $nodes = array_values($nodes);

        foreach (array_values($patterns) as $index => $pattern) {
            if (! self::matches($pattern, $nodes[$index], $parameters, $bound, $uses)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Binds the parameter to the value, or checks it is the value it was bound to before.
     *
     * @param  string  $parameter
     * @param  mixed  $node
     * @param  array<string, Expr>  $bound
     * @param  array<string, int>  $uses
     * @return bool
     */
    private static function bind(string $parameter, mixed $node, array &$bound, array &$uses): bool
    {
        if (! $node instanceof Expr) {
            return false;
        }

        $uses[$parameter] = ($uses[$parameter] ?? 0) + 1;

        if (! isset($bound[$parameter])) {
            $bound[$parameter] = $node;

            return true;
        }

        $none = [];
        $noUses = [];

        return self::matches($bound[$parameter], $node, [], $none, $noUses);
    }

    /**
     * Whether the value is read the same however often it is read: a variable, a property of one, a constant or a
     * literal.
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
