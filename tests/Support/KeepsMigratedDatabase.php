<?php

declare(strict_types=1);

namespace Tests\Support;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Laravel's RefreshDatabase on a database that stays from run to run: it is made anew only when its migrations changed,
 * or when a test that leaves rows in it took its mark away.
 */
trait KeepsMigratedDatabase
{
    use RefreshDatabase;

    /**
     * Makes the database anew, unless it was made from the migrations that stand here.
     */
    protected function migrateDatabases(): void
    {
        $database = DB::connection();
        $digest = HookDatabase::migrationDigest($this->app);

        if (HookDatabase::hasMigrationDigest($database, $digest)) {
            return;
        }

        HookDatabase::invalidateMigrationDigest($database);

        $result = $this->app->make(Kernel::class)->call('migrate:fresh', $this->migrateFreshUsing());

        if ($result !== 0) {
            throw new RuntimeException("The test database migration failed with exit code {$result}.");
        }

        HookDatabase::stampMigrationDigest($database, $digest);
    }
}
