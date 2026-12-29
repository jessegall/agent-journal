<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Closure;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt;
use Tests\Support\ScanCache\NodeIndex;
use Tools\Refactoring\PHP\Support\CodebaseTree;

/**
 * The calls of handle() a file writes on a job of the clock: one it makes with new or takes from the container.
 */
final readonly class ClockJobCallReader
{
    /**
     * The handle() calls written on a job of the clock.
     *
     * @param  array<array-key, Stmt>  $statements
     * @param  Closure(string): bool  $isClockJob
     * @return list<MethodCall>
     */
    public static function callsIn(array $statements, Closure $isClockJob): array
    {
        $variables = self::variablesIn($statements);
        $calls = [];

        foreach (self::callsNamed($statements, 'handle') as $call) {
            if (self::isOnClockJob($call->var, $variables, $isClockJob)) {
                $calls[] = $call;
            }
        }

        return $calls;
    }

    /**
     * The container calls of a job's handle() that hand it parameters, which the call without an actor drops.
     *
     * @param  array<array-key, Stmt>  $statements
     * @param  Closure(string): bool  $isClockJob
     * @return list<MethodCall>
     */
    public static function handedCallsIn(array $statements, Closure $isClockJob): array
    {
        $variables = self::variablesIn($statements);
        $calls = [];

        foreach (self::callsNamed($statements, 'call') as $call) {
            $callable = $call->args[0] ?? null;

            if (count($call->args) < 2 || ! $callable instanceof Arg || ! $callable->value instanceof Array_) {
                continue;
            }

            $receiver = $callable->value->items[0] ?? null;

            if ($receiver !== null && self::isOnClockJob($receiver->value, $variables, $isClockJob)) {
                $calls[] = $call;
            }
        }

        return $calls;
    }

    /**
     * The class of each variable a job was put in.
     *
     * @param  array<array-key, Stmt>  $statements
     * @return array<string, string>
     */
    private static function variablesIn(array $statements): array
    {
        $variables = [];

        foreach (NodeIndex::findInstanceOf($statements, Assign::class) as $assign) {
            foreach (self::classMadeBy($assign->expr) as $class) {
                if ($assign->var instanceof Variable && is_string($assign->var->name)) {
                    $variables[$assign->var->name] = $class;
                }
            }
        }

        return $variables;
    }

    /**
     * @param  array<array-key, Stmt>  $statements
     * @return list<MethodCall>
     */
    private static function callsNamed(array $statements, string $name): array
    {
        return array_values(array_filter(
            NodeIndex::findInstanceOf($statements, MethodCall::class),
            static fn (MethodCall $call): bool => $call->name instanceof Identifier && $call->name->toString() === $name,
        ));
    }

    /**
     * @param  array<string, string>  $variables
     * @param  Closure(string): bool  $isClockJob
     */
    private static function isOnClockJob(Expr $receiver, array $variables, Closure $isClockJob): bool
    {
        foreach (self::receiverClassOf($receiver, $variables) as $class) {
            return $isClockJob($class);
        }

        return false;
    }

    /**
     * @param  array<string, string>  $variables  the class of each variable a job was put in
     * @return Option<string>
     */
    private static function receiverClassOf(Expr $receiver, array $variables): Option
    {
        if ($receiver instanceof Variable && is_string($receiver->name)) {
            return Option::fromValue($variables[$receiver->name] ?? null);
        }

        return self::classMadeBy($receiver);
    }

    /**
     * The class the expression makes: new X or make(X::class).
     *
     * @return Option<string>
     */
    private static function classMadeBy(Expr $expression): Option
    {
        if ($expression instanceof New_ && $expression->class instanceof Name) {
            return new Some(CodebaseTree::resolvedNameOf($expression->class));
        }

        if (! $expression instanceof MethodCall || ! $expression->name instanceof Identifier) {
            return None::create();
        }

        $argument = $expression->args[0] ?? null;

        if ($expression->name->toString() !== 'make' || ! $argument instanceof Arg) {
            return None::create();
        }

        $value = $argument->value;

        if (! $value instanceof ClassConstFetch || ! $value->class instanceof Name) {
            return None::create();
        }

        return new Some(CodebaseTree::resolvedNameOf($value->class));
    }
}
