<?php

declare(strict_types=1);

namespace Tests\Architecture;

use App\Domains\DomainEntry;
use App\Domains\DomainRegistry;
use Symfony\Component\Finder\Finder;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\BoundaryReport;
use Tests\Architecture\Support\ModelTableReader;
use Tests\Architecture\Support\RawRecordAccess;
use Tests\Architecture\Support\TableOwner;
use Tests\Architecture\Support\TableScan;
use Tests\Architecture\Support\TableValidator;
use Tests\Architecture\Support\Violation;
use Tests\Support\ScanCache\DomainFileReader;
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

    #[TimeLimit(seconds: 45, reason: 'A cold cache reads the full tree for model declarations and table calls.')]
    public function test_no_domain_uses_a_table_it_can_not(): void
    {
        $registry = $this->app->make(DomainRegistry::class);
        $owners = [TableOwner::core(app_path()), ...array_map(TableOwner::fromDomain(...), $registry->all())];
        $validator = TableValidator::for($owners, database_path('migrations'));
        $files = DomainFileReader::in(
            [app_path(), ...array_map(fn (DomainEntry $entry) => $entry->folder, $registry->all())],
        );
        $uses = [...ModelTableReader::in($files), ...ArchitectureTester::findings(TableScan::class, $files)];

        $violations = [...$validator->violations($uses), ...$validator->migrationViolations()];

        $this->assertNoResults($violations, BoundaryReport::of($violations, base_path()));
    }

    #[TimeLimit(seconds: 45, reason: 'A cold cache parses the project PHP files, including its tests and tools.')]
    public function test_no_code_reaches_records_past_their_model(): void
    {
        $violations = ArchitectureTester::findings(RawRecordAccess::class, self::projectPhpFiles());

        $this->assertNoResults($violations, BoundaryReport::of($violations, base_path()));
    }

    public function test_a_planted_raw_query_is_found(): void
    {
        $violations = ArchitectureTester::findings(RawRecordAccess::class,
            [base_path(self::RAW_FIXTURES.'/PlantedQuery.php')],
        );

        $this->assertSame(
            ['DB::table()', 'DB::select()', '->table()', '->from()', '->join()'],
            array_map(fn (Violation $violation) => $violation->subject, $violations),
        );
    }

    /** @return list<string> */
    private static function projectPhpFiles(): array
    {
        $files = Finder::create()->files()->name('*.php')->in(base_path())
            ->ignoreDotFiles(false)->ignoreVCSIgnored(true)
            ->exclude(['vendor', 'node_modules', '.journal', '.commandments', 'project-checkouts', 'storage', 'bootstrap/cache'])
            ->notPath('~(?:^|/)migrations/~i')
            ->notPath('~^'.preg_quote(self::RAW_FIXTURES, '~').'/~')
            ->sortByName();
        $paths = [];

        foreach ($files as $file) {
            $paths[] = $file->getPathname();
        }

        return $paths;
    }
}
