<?php

declare(strict_types=1);

namespace Tests\Architecture;

use App\Domains\DomainEntry;
use App\Domains\DomainRegistry;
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

    public function test_no_code_reaches_records_past_their_model(): void
    {
        $folders = [
            app_path(),
            ...array_map(fn (DomainEntry $entry) => $entry->folder, $this->app->make(DomainRegistry::class)->all()),
        ];
        $violations = ScanCache::findings(new RawRecordAccess(), DomainFiles::in($folders));

        $this->assertNoResults($violations, BoundaryReport::of($violations, base_path()));
    }

    public function test_a_planted_raw_query_is_found(): void
    {
        $violations = ScanCache::findings(
            new RawRecordAccess(),
            DomainFiles::in([base_path('tests/Fixtures/Boundary/RawRows')]),
        );

        $this->assertSame(
            ['DB::table()', 'DB::select()', '->table()', '->from()', '->join()'],
            array_map(fn (Violation $violation) => $violation->subject, $violations),
        );
    }
}
