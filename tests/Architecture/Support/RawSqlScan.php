<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Deprecated\Support\ScanCache\DomainFileReader;
use Tests\Deprecated\Support\ScanCache\NodeIndex;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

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

    // ----------[ Rule ]----------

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

    // ----------[ Tests ]----------

    /**
     * Code reads and writes rows through Eloquent, never through SQL written by hand. Only the query machinery in
     * app/Models/Support speaks SQL, for what Eloquent cannot say, such as a transaction's timeouts or an advisory lock.
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            public function fixtures(): array
            {
                return [new FixtureCase('sql written by hand is found and a builder query is not', ['tests/Deprecated/Fixtures/RawSql'], [16, 22, 23, 24, 25])];
            }

            private const string QUERY_FOLDER = 'app/Models/Support/';

            private const string FIX = 'Write the query with the builder, a named scope or a relation; SQL that Eloquent cannot '
                .'say goes behind a method in app/Models/Support:';

            public function test_sql_written_by_hand_is_found_and_a_builder_query_is_not(): void
            {
                $found = ArchitectureTester::findingsInFolders(RawSqlScan::class, [base_path('tests/Deprecated/Fixtures/RawSql')]);

                $this->assertSame([16, 22, 23, 24, 25], array_values($found)[0]);
            }

            public function test_no_code_outside_the_query_machinery_writes_sql(): void
            {
                $found = [];

                foreach (ArchitectureTester::findingsInFolders(RawSqlScan::class, [app_path(), ...DomainFileReader::domainCode()]) as $path => $lines) {
                    $relative = self::relativeOf($path);

                    if (! str_starts_with($relative, self::QUERY_FOLDER)) {
                        array_push($found, ...array_map(static fn (int $line) => "{$relative}:{$line}", $lines));
                    }
                }

                $this->assertNoResults($found, self::FIX."\n".implode("\n", $found));
            }

            private static function relativeOf(string $path): string
            {
                $root = base_path().'/';

                return str_starts_with($path, $root) ? substr($path, strlen($root)) : $path;
            }
        };
    }
}
