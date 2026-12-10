<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Architecture\Engine\FixtureCase;

/**
 * The lines of a file that write SQL by hand: a builder's raw calls (whereRaw, selectRaw, orderByRaw and the rest),
 * DB::raw and the DB facade's statements, a statement given SQL text, and a heredoc labelled SQL.
 *
 * @extends ArchitectureValidator<int>
 */
final readonly class RawSqlScan extends ArchitectureValidator
{
    /**
     * The builder calls that take SQL text.
     */
    private const array RAW_CALLS = [
        'whereRaw', 'orWhereRaw', 'selectRaw', 'fromRaw', 'orderByRaw', 'groupByRaw', 'havingRaw', 'orHavingRaw',
        'whereNotRaw', 'orWhereNotRaw',
    ];

    /**
     * The connection calls that run the SQL text they are given, on any receiver.
     */
    private const array STATEMENT_CALLS = ['statement', 'unprepared', 'raw'];

    /**
     * The DB facade's calls that run SQL; a builder's select, insert, update and delete take no SQL.
     */
    private const array FACADE_CALLS = ['statement', 'unprepared', 'raw', 'select', 'selectOne', 'insert', 'update', 'delete'];

    public function key(): string
    {
        return 'raw-sql-3';
    }

    public function collect(ParsedFile $file): array
    {
        $nodes = NodeIndex::find($file->statements, self::isRawSql(...));
        $lines = array_values(array_unique(array_map(self::lineOf(...), $nodes)));
        sort($lines);

        return $lines;
    }

    private static function isRawSql(Node $node): bool
    {
        $isText = $node instanceof Scalar\String_ || $node instanceof Scalar\InterpolatedString;

        if ($isText && $node->getAttribute('docLabel') === 'SQL') {
            return true;
        }

        $isCall = $node instanceof Expr\MethodCall || $node instanceof Expr\NullsafeMethodCall || $node instanceof Expr\StaticCall;

        if (! $isCall || ! $node->name instanceof Identifier || $node->isFirstClassCallable()) {
            return false;
        }

        $name = $node->name->toString();

        if (in_array($name, self::RAW_CALLS, true)) {
            return true;
        }

        $isFacadeCall = self::isDatabaseFacade($node) && in_array($name, self::FACADE_CALLS, true);

        $isStatement = in_array($name, self::STATEMENT_CALLS, true) && ! $node instanceof Expr\StaticCall;

        return $isFacadeCall || ($isStatement && self::isGivenText($node));
    }

    private static function isDatabaseFacade(Expr\MethodCall|Expr\NullsafeMethodCall|Expr\StaticCall $call): bool
    {
        return $call instanceof Expr\StaticCall && $call->class instanceof Name && $call->class->getLast() === 'DB';
    }

    private static function isGivenText(Expr\MethodCall|Expr\NullsafeMethodCall|Expr\StaticCall $call): bool
    {
        $first = $call->getArgs()[0]->value ?? null;

        return $first instanceof Scalar\String_ || $first instanceof Scalar\InterpolatedString;
    }

    private static function lineOf(Node $node): int
    {
        return $node->getStartLine();
    }
    /**
     * @return list<FixtureCase>
     */
    public function fixtureCases(): array
    {
        return [new FixtureCase('sql written by hand is found and a builder query is not', ['tests/Fixtures/RawSql'], [16, 22, 23, 24, 25])];
    }
}
