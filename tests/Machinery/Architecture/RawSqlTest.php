<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\RawSqlScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

/**
 * Code reads and writes rows through Eloquent, never through SQL written by hand. Only the query machinery in
 * app/Models/Support speaks SQL, for what Eloquent cannot say, such as a transaction's timeouts or an advisory lock.
 */
#[TimeLimit(seconds: 30, reason: 'It parses every PHP file of the app and the domains.')]
final class RawSqlTest extends TestCase
{
    private const string QUERY_FOLDER = 'app/Models/Support/';

    private const string FIX = 'Write the query with the builder, a named scope or a relation; SQL that Eloquent cannot '
        .'say goes behind a method in app/Models/Support:';

    public function test_sql_written_by_hand_is_found_and_a_builder_query_is_not(): void
    {
        $found = ArchitectureTester::findingsInFolders(RawSqlScan::class, [base_path('tests/Fixtures/RawSql')]);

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
}
