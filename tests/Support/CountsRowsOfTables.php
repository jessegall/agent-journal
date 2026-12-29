<?php

declare(strict_types=1);

namespace Tests\Support;

use Illuminate\Support\Facades\DB;

/**
 * Counts what every table of the database holds, to see what something leaves behind.
 */
trait CountsRowsOfTables
{
    /**
     * The rows of each table by its name, in the order of the names.
     *
     * @return array<string, int>
     */
    private function rowsOfTables(): array
    {
        $found = DB::select("SELECT tablename FROM pg_tables WHERE schemaname = 'public' ORDER BY tablename");
        $rows = [];

        foreach ($found as $table) {
            $rows[$table->tablename] = DB::table($table->tablename)->count();
        }

        return $rows;
    }
}
