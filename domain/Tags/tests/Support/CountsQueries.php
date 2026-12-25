<?php

declare(strict_types=1);

namespace Domain\Tags\Tests\Support;

use Closure;
use Illuminate\Support\Facades\DB;

/**
 * Counts what a piece of work reads from the database.
 */
trait CountsQueries
{
    /**
     * How many queries the work runs.
     *
     * @param  Closure(): mixed  $work
     * @return int
     */
    private function queryCountOf(Closure $work): int
    {
        DB::flushQueryLog();

        DB::enableQueryLog();

        $work();

        DB::disableQueryLog();

        return count(DB::getQueryLog());
    }
}
