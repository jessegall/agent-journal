<?php

declare(strict_types=1);

namespace Tests\Engine;

use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject('database/migrations/2027_02_28_100000_count_the_rows_of_every_table_again.php')]
final class CountEveryTableMigrationTest extends EngineTestCase
{
    public function test_a_column_that_changed_its_type_has_statistics_again(): void
    {
        DB::statement('alter table migrations alter column migration type varchar(250)');
        $this->assertFalse($this->hasStatistics());

        $migration = require base_path(
            'database/migrations/2027_02_28_100000_count_the_rows_of_every_table_again.php',
        );
        $migration->up();

        $this->assertTrue($this->hasStatistics());
    }

    /**
     * Whether the database has counted the names of the migrations.
     */
    private function hasStatistics(): bool
    {
        return DB::table('pg_stats')->where('tablename', 'migrations')->where('attname', 'migration')->exists();
    }
}
