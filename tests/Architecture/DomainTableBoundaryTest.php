<?php

declare(strict_types=1);

namespace Tests\Architecture;

use App\Domains\DomainEntry;
use App\Domains\DomainRegistry;
use Symfony\Component\Finder\Finder;
use Tests\Architecture\Support\BoundaryReport;
use Tests\Architecture\Support\ModelTables;
use Tests\Architecture\Support\RawRecordAccess;
use Tests\Architecture\Support\TableChecker;
use Tests\Architecture\Support\TableOwner;
use Tests\Architecture\Support\TableScan;
use Tests\Architecture\Support\Violation;
use Tests\Support\ScanCache\DomainFiles;
use Tests\Support\ScanCache\ScanCache;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * Every domain and Core uses only its own tables; another owner's table is reached through what that owner exports.
 * It does not see raw SQL text, a column named with its table such as where('tasks.id') or
 * select('tasks.*'), and a query built in another file and passed in.
 */
#[TimeLimit(seconds: 15, reason: 'It parses every PHP file of the project.')]
final class DomainTableBoundaryTest extends TestCase
{
    private const string RAW_FIXTURES = 'tests/Fixtures/Boundary/RawRows';

    private const string BOUNDED_READS_FIXTURE = '.commandments/custom/samples/BoundedReads.php';

    #[TimeLimit(seconds: 45, reason: 'A cold cache reads the full tree for model declarations and table calls.')]
    public function test_no_domain_uses_a_table_it_can_not(): void
    {
        $registry = $this->app->make(DomainRegistry::class);
        $owners = [TableOwner::core(app_path()), ...array_map(TableOwner::fromDomain(...), $registry->all())];
        $checker = TableChecker::for($owners, database_path('migrations'));
        $files = DomainFiles::in(
            [app_path(), ...array_map(fn (DomainEntry $entry) => $entry->folder, $registry->all())],
        );
        $uses = [...ModelTables::in($files), ...ScanCache::findings(new TableScan(), $files)];

        $violations = [...$checker->violations($uses), ...$checker->migrationViolations()];

        $this->assertNoResults($violations, BoundaryReport::of($violations, base_path()));
    }

    #[TimeLimit(seconds: 45, reason: 'A cold cache parses the project PHP files, including its tests and tools.')]
    public function test_no_code_reaches_records_past_their_model(): void
    {
        $violations = ScanCache::findings(new RawRecordAccess(), self::projectPhpFiles());

        $this->assertNoResults($violations, BoundaryReport::of($violations, base_path()));
    }

    public function test_a_planted_raw_query_is_found(): void
    {
        $violations = ScanCache::findings(
            new RawRecordAccess(),
            [base_path(self::RAW_FIXTURES.'/PlantedQueries.php')],
        );

        $this->assertSame(
            ['DB::table()', 'DB::select()', '->table()', '->from()', '->join()'],
            array_map(fn (Violation $violation) => $violation->subject, $violations),
        );
    }

    public function test_raw_queries_in_the_bounded_reads_fixture_are_found(): void
    {
        $violations = ScanCache::findings(new RawRecordAccess(), [base_path(self::BOUNDED_READS_FIXTURE)]);

        $this->assertSame(
            ['DB::table()', 'DB::table()', 'DB::select()'],
            array_map(fn (Violation $violation) => $violation->subject, $violations),
        );
    }

    /** @return list<string> */
    private static function projectPhpFiles(): array
    {
        $files = Finder::create()->files()->name('*.php')->in(base_path())
            ->ignoreDotFiles(false)->ignoreVCSIgnored(true)
            ->exclude(['vendor', 'node_modules', '.journal', 'project-checkouts', 'storage', 'bootstrap/cache'])
            ->notPath('~(?:^|/)migrations/~i')
            ->notPath('~^'.preg_quote(self::RAW_FIXTURES, '~').'/~')
            ->notPath(self::BOUNDED_READS_FIXTURE)
            ->sortByName();
        $paths = [];

        foreach ($files as $file) {
            $paths[] = $file->getPathname();
        }

        return $paths;
    }
}
