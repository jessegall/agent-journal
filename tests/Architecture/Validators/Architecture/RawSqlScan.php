<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Architecture;

use Illuminate\Support\Str;
use Override;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The lines of a file that write SQL by hand: a builder's raw calls (whereRaw, selectRaw, orderByRaw and the rest),
 * DB::raw and the DB facade's statements, a statement given SQL text, and a heredoc labelled SQL.
 *
 * @extends CodeValidator<int>
 */
final readonly class RawSqlScan extends CodeValidator
{
    /**
     * The builder calls that take SQL text.
     */
    private const array RAW_CALLS = [
        'whereRaw',
        'orWhereRaw',
        'selectRaw',
        'fromRaw',
        'orderByRaw',
        'groupByRaw',
        'havingRaw',
        'orHavingRaw',
        'whereNotRaw',
        'orWhereNotRaw',
    ];

    /**
     * The connection calls that run the SQL text they are given, on any receiver.
     */
    private const array STATEMENT_CALLS = ['statement', 'unprepared', 'raw'];

    /**
     * The DB facade's calls that run SQL; a builder's select, insert, update and delete take no SQL.
     */
    private const array FACADE_CALLS = [
        'statement',
        'unprepared',
        'raw',
        'select',
        'selectOne',
        'insert',
        'update',
        'delete',
    ];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'raw-sql-3';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $nodes = NodeIndex::findOfTypes(
            $file->statements,
            [
                Node\Scalar\String_::class,
                Node\Scalar\InterpolatedString::class,
                Node\Expr\MethodCall::class,
                Node\Expr\NullsafeMethodCall::class,
                Node\Expr\StaticCall::class,
            ],
            self::isRawSql(...),
        );
        $lines = array_values(array_unique(array_map(self::lineOf(...), $nodes)));

        sort($lines);

        return $lines;
    }

    /**
     * @param  Node  $node
     * @return bool
     */
    private static function isRawSql(Node $node): bool
    {
        $isText = $node instanceof Scalar\String_ || $node instanceof Scalar\InterpolatedString;

        if ($isText && $node->getAttribute('docLabel') === 'SQL') {
            return true;
        }

        $isCall = $node instanceof Expr\MethodCall
            || $node instanceof Expr\NullsafeMethodCall
            || $node instanceof Expr\StaticCall;

        if (! $isCall || ! $node->name instanceof Identifier || $node->isPartialFunctionApplication()) {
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

    /**
     * @param  Expr\MethodCall|Expr\NullsafeMethodCall|Expr\StaticCall  $call
     * @return bool
     */
    private static function isDatabaseFacade(Expr\MethodCall|Expr\NullsafeMethodCall|Expr\StaticCall $call): bool
    {
        return $call instanceof Expr\StaticCall && $call->class instanceof Name && $call->class->getLast() === 'DB';
    }

    /**
     * @param  Expr\MethodCall|Expr\NullsafeMethodCall|Expr\StaticCall  $call
     * @return bool
     */
    private static function isGivenText(Expr\MethodCall|Expr\NullsafeMethodCall|Expr\StaticCall $call): bool
    {
        $first = $call->getArgs()[0]->value ?? null;

        return $first instanceof Scalar\String_ || $first instanceof Scalar\InterpolatedString;
    }

    /**
     * @param  Node  $node
     * @return int
     */
    private static function lineOf(Node $node): int
    {
        return $node->getStartLine();
    }

    // ----------[ Tests ]----------

    /**
     * Code reads and writes rows through Eloquent, never through SQL written by hand. Only a model and the folder beside
     * it speak SQL, for what Eloquent cannot say, such as a function of the database.
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new FixtureCase('sql written by hand is found and a builder query is not', ['tests/Fixtures/RawSql'], [
                        16,
                        22,
                        23,
                        24,
                        25,
                    ]),
                ];
            }

            /**
             * The folder of the models, whose scopes say what a record's query needs.
             */
            private const string MODEL_FOLDER = '/Models/';

            /**
             * The query builder of every model, and the scopes every model may use.
             */
            private const array SHARED_QUERIES = ['app/Engine/Domains/ModelQuery.php', 'app/Engine/Domains/Concerns/'];

            /**
             * The folder of the migrations, which are the SQL of a table as it was made.
             */
            private const string MIGRATION_FOLDER = '/migrations/';

            private const string FIX = 'Write the query with the builder, a named scope or a relation; SQL that Eloquent cannot '
                .'say goes in a scope of the model it reads, or in the Models/Support folder when several models use it:';

            public function test_sql_written_by_hand_is_found_and_a_builder_query_is_not(): void
            {
                $found = CodeValidatorRegistry::findingsInFolders(RawSqlScan::class, [
                    base_path('tests/Fixtures/RawSql'),
                ]);

                $this->assertSame([16, 22, 23, 24, 25], array_values($found)[0]);
            }

            public function test_no_code_outside_the_query_machinery_writes_sql(): void
            {
                $found = [];

                foreach (CodeValidatorRegistry::findingsInFolders(RawSqlScan::class, [
                    app_path(),
                    ...DomainFileReader::domainCode(),
                ]) as $path => $lines) {
                    $relative = self::relativeOf($path);

                    if (! Str::contains($relative, [
                        self::MODEL_FOLDER,
                        self::MIGRATION_FOLDER,
                        ...self::SHARED_QUERIES,
                    ])) {
                        array_push($found, ...array_map(static fn (int $line) => "{$relative}:{$line}", $lines));
                    }
                }

                $this->assertNoResults($found, self::FIX."\n".implode("\n", $found));
            }

            /**
             * @param  string  $path
             * @return string
             */
            private static function relativeOf(string $path): string
            {
                $root = base_path().'/';

                if (str_starts_with($path, $root)) {
                    return substr($path, strlen($root));
                }

                return $path;
            }
        };
    }
}
