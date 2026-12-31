<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use Closure;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Support\ScanCache\NodeIndex;
use Tools\Refactoring\PHP\Support\CodebaseTree;

/**
 * Reads the records a command handler reads through a query of a model into a local, and the call of a method of that
 * model the local is handed to, for the rule that finds them and the tool that moves the read into the model.
 */
final class HandedReadReader
{
    /**
     * The calls that end a query in a list of records.
     */
    private const array LIST_READS = ['get', 'all', 'values'];

    /**
     * The calls that end a query in one record or an Option of one.
     */
    private const array ONE_READS = ['first', 'firstOrFail', 'sole', 'option'];

    /**
     * The calls that find records by their ids: those are the records a command names, which a model may take.
     */
    private const array ID_READS = ['find', 'findOrFail', 'findMany', 'findOr', 'whereKey'];

    /**
     * The method that starts every query of a model.
     */
    public const string QUERY = 'query';

    /**
     * Each local the method assigns a read of a model's records, one or a list, other than a read by ids.
     *
     * @param  ClassMethod  $method
     * @param  Closure(StaticCall): bool  $startsQuery  whether the static call starts a query of a model
     * @return list<HandedRead>
     */
    public static function readsIn(ClassMethod $method, Closure $startsQuery): array
    {
        $reads = [];

        foreach (NodeIndex::findInstanceOf($method->stmts ?? [], Assign::class) as $assign) {
            $read = self::readOf($assign, $startsQuery);

            if ($read !== null) {
                $reads[] = $read;
            }
        }

        return $reads;
    }

    /**
     * The call of the method that hands the read's local, as one of its arguments, to a method the read's model declares,
     * when the local is read only to be handed in:
     * a static call on the model, or a call on a parameter or a local that holds one of its records; null for none.
     *
     * @param  ClassMethod  $method
     * @param  HandedRead  $read
     * @param  list<HandedRead>  $reads  every read of the method, which tells what its locals hold
     * @param  Closure(class-string, string): bool  $isModelMethod  whether the model, by its class, declares the method of the name
     * @return MethodCall|StaticCall|null
     */
    public static function handingCallOf(ClassMethod $method, HandedRead $read, array $reads, Closure $isModelMethod): MethodCall|StaticCall|null
    {
        if (self::isReadBeyondHanding($method, $read)) {
            return null;
        }

        $calls = NodeIndex::findOfTypes($method->stmts ?? [], [MethodCall::class, StaticCall::class], self::isCall(...));

        foreach ($calls as $call) {
            $name = $call instanceof MethodCall || $call instanceof StaticCall ? self::nameOf($call) : '';
            $isModelRead = $name !== '' && $name !== self::QUERY && $isModelMethod($read->model, $name);
            $receiver = $isModelRead ? self::receiverModelOf($call, $method, $reads) : '';

            $isCall = $call instanceof MethodCall || $call instanceof StaticCall;

            if ($isCall && $receiver === $read->model && self::isHandedIn($call, $read->variable)) {
                return $call;
            }
        }

        return null;
    }

    /**
     * Whether the handler uses the local more than once beside its read, so it is not read only to be handed in.
     */
    private static function isReadBeyondHanding(ClassMethod $method, HandedRead $read): bool
    {
        $uses = NodeIndex::findOfTypes(
            $method->stmts ?? [],
            [Variable::class],
            static fn (Node $node): bool => $node instanceof Variable && $node->name === $read->variable,
        );

        return count($uses) > 2;
    }

    /**
     * The static call a chain of calls starts at, such as Mark::query() in Mark::query()->forActor($actor)->get().
     */
    public static function startOf(Expr $chain): StaticCall|null
    {
        while ($chain instanceof MethodCall) {
            $chain = $chain->var;
        }

        if ($chain instanceof StaticCall) {
            return $chain;
        }

        return null;
    }

    /**
     * The place among the call's arguments where the local is handed in, by its name or its place; null when it is not.
     */
    public static function argumentOf(MethodCall|StaticCall $call, string $variable): int|null
    {
        foreach ($call->args as $position => $argument) {
            if (
                $argument instanceof Arg
                && $argument->value instanceof Variable
                && $argument->value->name === $variable
            ) {
                return $position;
            }
        }

        return null;
    }

    /**
     * The read the assignment makes, when it gives a local the end of a model's query.
     *
     * @param  Assign  $assign
     * @param  Closure(StaticCall): bool  $startsQuery
     * @return HandedRead|null
     */
    private static function readOf(Assign $assign, Closure $startsQuery): HandedRead|null
    {
        $variable = $assign->var instanceof Variable && is_string($assign->var->name) ? $assign->var->name : '';
        $last = $assign->expr instanceof MethodCall ? self::nameOf($assign->expr) : '';
        $isList = in_array($last, self::LIST_READS, true);
        $isRead = $isList || in_array($last, self::ONE_READS, true);
        $start = $isRead ? self::startOf($assign->expr) : null;

        $isQuery = $variable !== ''
            && $start !== null
            && $start->class instanceof Name
            && ! self::readsByIds($assign->expr)
            && $startsQuery($start);

        if (! $isQuery) {
            return null;
        }

        /**
         * @var class-string $model
         */
        $model = CodebaseTree::resolvedNameOf($start->class);

        return new HandedRead($assign, $variable, $model, $isList);
    }

    /**
     * Whether a step of the chain finds records by their ids.
     */
    private static function readsByIds(Expr $chain): bool
    {
        while ($chain instanceof MethodCall || $chain instanceof StaticCall) {
            if (in_array(self::nameOf($chain), self::ID_READS, true)) {
                return true;
            }

            $chain = $chain instanceof MethodCall ? $chain->var : null;
        }

        return false;
    }

    /**
     * The model the call is made on: the class of a static call, or the class of the record a variable holds.
     *
     * @param  MethodCall|StaticCall  $call
     * @param  ClassMethod  $method
     * @param  list<HandedRead>  $reads
     * @return string
     */
    private static function receiverModelOf(MethodCall|StaticCall $call, ClassMethod $method, array $reads): string
    {
        if ($call instanceof StaticCall) {
            if ($call->class instanceof Name) {
                return CodebaseTree::resolvedNameOf($call->class);
            }

            return '';
        }

        $variable = $call->var instanceof Variable && is_string($call->var->name) ? $call->var->name : '';

        foreach ($method->params as $parameter) {
            $isNamed = $variable !== '' && $parameter->var instanceof Variable && $parameter->var->name === $variable;

            if ($isNamed && $parameter->type instanceof Name) {
                return CodebaseTree::resolvedNameOf($parameter->type);
            }
        }

        foreach ($reads as $read) {
            if ($read->variable === $variable && ! $read->isList) {
                return $read->model;
            }
        }

        return '';
    }

    /**
     * Whether the local is one of the call's arguments.
     */
    private static function isHandedIn(MethodCall|StaticCall $call, string $variable): bool
    {
        return self::argumentOf($call, $variable) !== null;
    }

    /**
     * Whether the node is a call of a method, static or not, with its arguments.
     */
    private static function isCall(Node $node): bool
    {
        return ($node instanceof MethodCall || $node instanceof StaticCall) && ! $node->isPartialFunctionApplication();
    }

    /**
     * The name of the method the call calls; empty when it is worked out.
     */
    private static function nameOf(MethodCall|StaticCall $call): string
    {
        if ($call->name instanceof Identifier) {
            return $call->name->toString();
        }

        return '';
    }
}
