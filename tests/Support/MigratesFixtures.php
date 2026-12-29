<?php

declare(strict_types=1);

namespace Tests\Support;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\DB;

/**
 * Adds the tables of a fixture inside the transaction of a test.
 */
trait MigratesFixtures
{
    /**
     * Runs the migrations of the folder that the test database does not have yet, and nothing that follows an update of
     * the journal: that changes the rights on every table, which the test would hold until its end.
     */
    protected function migrateFixtures(string $folder): void
    {
        $files = $this->app->make(Filesystem::class);
        $paths = [];

        foreach ($files->glob("{$folder}/*.php") as $path) {
            $paths[basename($path, '.php')] = $path;
        }

        $ran = DB::table('migrations')->whereIn('migration', array_keys($paths))->pluck('migration')->flip();

        foreach (array_diff_key($paths, $ran->all()) as $path) {
            $files->getRequire($path)->up();
        }
    }
}
