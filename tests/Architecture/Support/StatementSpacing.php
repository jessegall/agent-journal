<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Stmt;
use Tests\Support\ScanCache\NodeIndex;

/**
 * Finds where a blank line belongs between the statements of a body: between any two that do not set something on one
 * object, both make a local, both yield, call methods of one action word, or stand in a run of calls on one object.
 */
final readonly class StatementSpacing
{
    /**
     * How many calls on one object in a row read as one list.
     */
    private const int RUN_LENGTH = 3;

    /**
     * The lines after which a blank line is missing, in order.
     *
     * @param  array<Node>  $statements
     * @return list<int>
     */
    public static function linesNeedingBlankAfter(array $statements): array
    {
        $lines = [];

        foreach (NodeIndex::findOfTypes(
            $statements,
            [
                Node\Stmt\ClassMethod::class,
                Node\Stmt\Function_::class,
                Node\Expr\Closure::class,
                Node\Stmt\Foreach_::class,
                Node\Stmt\For_::class,
                Node\Stmt\While_::class,
                Node\Stmt\Do_::class,
                Node\Stmt\If_::class,
                Node\Stmt\ElseIf_::class,
                Node\Stmt\Else_::class,
                Node\Stmt\TryCatch::class,
                Node\Stmt\Catch_::class,
                Node\Stmt\Finally_::class,
            ],
            self::isBody(...),
        ) as $body) {
            $lines = [...$lines, ...self::missingIn(array_values($body->stmts ?? []))];
        }

        $distinct = array_values(array_unique($lines));

        sort($distinct);

        return $distinct;
    }

    /**
     * The lines of one body after which a blank line is missing.
     *
     * @param  list<Stmt>  $statements
     * @return list<int>
     */
    private static function missingIn(array $statements): array
    {
        $groups = array_map(self::groupOf(...), $statements);
        $lines = [];

        for ($position = 1; $position < count($statements); $position++) {
            $previous = $statements[$position - 1];
            $next = $statements[$position];
            $isTouching = self::firstLineOf($next) === $previous->getEndLine() + 1;

            if ($isTouching && ! self::standTogether($groups, $position)) {
                $lines[] = $previous->getEndLine();
            }
        }

        return $lines;
    }

    /**
     * Whether the statement at the position stands together with the one before it.
     *
     * @param  list<array{sort: string, owner: string, verb: string}>  $groups
     * @param  int  $position
     * @return bool
     */
    private static function standTogether(array $groups, int $position): bool
    {
        $previous = $groups[$position - 1];
        $next = $groups[$position];

        if ($previous['sort'] !== $next['sort'] || $next['sort'] === 'alone') {
            return false;
        }

        return match ($next['sort']) {
            'set' => $previous['owner'] === $next['owner'],
            'call' => $previous['verb'] === $next['verb'] || self::isInRun($groups, $position),
            default => true,
        };
    }

    /**
     * Whether both the call at the position and the one before it stand in a run of calls on one object.
     *
     * @param  list<array{sort: string, owner: string, verb: string}>  $groups
     * @param  int  $position
     * @return bool
     */
    private static function isInRun(array $groups, int $position): bool
    {
        $owner = $groups[$position]['owner'];
        $isRepeatedCall = self::isRepeated($groups, $position - 2) || self::isRepeated($groups, $position);

        if ($groups[$position - 1]['owner'] !== $owner || $isRepeatedCall) {
            return false;
        }

        $first = $position;
        $last = $position;

        while ($first > 0 && self::callsOn($groups[$first - 1], $owner)) {
            $first--;
        }

        while ($last + 1 < count($groups) && self::callsOn($groups[$last + 1], $owner)) {
            $last++;
        }

        return $last - $first + 1 >= self::RUN_LENGTH;
    }

    /**
     * Whether the statement at the position and the one after it are calls of one action word, which are a list of their own.
     *
     * @param  list<array{sort: string, owner: string, verb: string}>  $groups
     * @param  int  $position
     * @return bool
     */
    private static function isRepeated(array $groups, int $position): bool
    {
        $first = $groups[$position] ?? null;
        $second = $groups[$position + 1] ?? null;

        return $first !== null && $second !== null && $first['sort'] === 'call' && $first === $second;
    }

    /**
     * Whether the statement is a call on the object.
     *
     * @param  array{sort: string, owner: string, verb: string}  $group
     * @param  string  $owner
     * @return bool
     */
    private static function callsOn(array $group, string $owner): bool
    {
        return $group['sort'] === 'call' && $group['owner'] === $owner;
    }

    /**
     * What the statement does: its sort, the object it does it to and the action word of the method it calls.
     *
     * @param  Stmt  $statement
     * @return array{sort: string, owner: string, verb: string}
     */
    private static function groupOf(Stmt $statement): array
    {
        $expression = $statement instanceof Stmt\Expression ? $statement->expr : null;
        $isApart = $expression === null || $statement->getStartLine() !== $statement->getEndLine();

        if ($isApart) {
            return self::group('alone');
        }

        if (NodeIndex::findFirst([$expression], self::isYield(...)) !== null) {
            return self::group('yield');
        }

        $target = self::targetOf($expression);

        return match (true) {
            $target instanceof Expr\PropertyFetch => self::group('set', self::nameOf($target->var)),
            $target instanceof Expr\StaticPropertyFetch => self::group('set', 'static'),
            $target instanceof Expr\ArrayDimFetch => self::group('set', self::nameOf($target->var)),
            $target !== null => self::group('local'),
            default => self::callGroupOf($expression),
        };
    }

    /**
     * The group of a call: the object its chain starts at and the action word of the chain's first method.
     *
     * @param  Expr  $expression
     * @return array{sort: string, owner: string, verb: string}
     */
    private static function callGroupOf(Expr $expression): array
    {
        $first = $expression;

        while (
            ($first instanceof Expr\MethodCall || $first instanceof Expr\NullsafeMethodCall)
            && $first->var instanceof Expr\CallLike
        ) {
            $first = $first->var;
        }

        $name = $first instanceof Expr\MethodCall || $first instanceof Expr\StaticCall || $first instanceof Expr\FuncCall ? $first->name : null;

        if (! $name instanceof Node\Identifier && ! $name instanceof Node\Name) {
            return self::group('alone');
        }

        $owner = match (true) {
            $first instanceof Expr\MethodCall => self::nameOf($first->var),
            $first instanceof Expr\StaticCall && $first->class instanceof Node\Name => $first->class->toString(),
            default => '',
        };

        return self::group('call', $owner, (string) preg_replace('/[A-Z_].*$/', '', $name->toString()));
    }

    /**
     * What the statement writes to; null when it writes nothing.
     */
    private static function targetOf(Expr $expression): Expr|null
    {
        $writes = $expression instanceof Expr\Assign
            || $expression instanceof Expr\AssignOp
            || $expression instanceof Expr\AssignRef
            || $expression instanceof Expr\PostInc
            || $expression instanceof Expr\PreInc
            || $expression instanceof Expr\PostDec
            || $expression instanceof Expr\PreDec;

        if ($writes) {
            return $expression->var;
        }

        return null;
    }

    /**
     * The object or variable as a text, such as $this->app; every other expression gives its sort of node.
     */
    private static function nameOf(Expr $expression): string
    {
        return match (true) {
            $expression instanceof Expr\Variable && is_string($expression->name) => $expression->name,
            $expression instanceof Expr\PropertyFetch && $expression->name instanceof Node\Identifier => self::nameOf($expression->var).'->'.$expression->name->toString(),
            $expression instanceof Expr\ArrayDimFetch => self::nameOf($expression->var),
            default => $expression->getType(),
        };
    }

    /**
     * One group by its parts.
     *
     * @param  string  $sort
     * @param  string  $owner
     * @param  string  $verb
     * @return array{sort: string, owner: string, verb: string}
     */
    private static function group(string $sort, string $owner = '', string $verb = ''): array
    {
        return [
            'sort' => $sort,
            'owner' => $owner,
            'verb' => $verb,
        ];
    }

    /**
     * Whether the node is a yield or a yield from.
     */
    private static function isYield(Node $node): bool
    {
        return $node instanceof Expr\Yield_ || $node instanceof Expr\YieldFrom;
    }

    /**
     * Whether the node holds the statements of a function or of a block in one.
     */
    private static function isBody(Node $node): bool
    {
        $isFunction = $node instanceof Stmt\ClassMethod
            || $node instanceof Stmt\Function_
            || $node instanceof Expr\Closure;
        $isLoop = $node instanceof Stmt\Foreach_
            || $node instanceof Stmt\For_
            || $node instanceof Stmt\While_
            || $node instanceof Stmt\Do_;
        $isChoice = $node instanceof Stmt\If_ || $node instanceof Stmt\ElseIf_ || $node instanceof Stmt\Else_;
        $isAttempt = $node instanceof Stmt\TryCatch || $node instanceof Stmt\Catch_ || $node instanceof Stmt\Finally_;

        return $isFunction || $isLoop || $isChoice || $isAttempt;
    }

    /**
     * The first line of the statement, its comments included.
     */
    private static function firstLineOf(Stmt $statement): int
    {
        $comments = $statement->getComments();

        if ($comments === []) {
            return $statement->getStartLine();
        }

        return $comments[0]->getStartLine();
    }
}
