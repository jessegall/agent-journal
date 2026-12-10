<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support;

use App\Support\Reads\Contracts\ReadMeter;
use App\Support\Reads\Dtos\ReadCount;

/**
 * Reads the queries and models a call ran and loaded.
 */
trait CountsQueries
{
    /**
     * @param  callable(): mixed  $call
     */
    protected function readCounts(callable $call): ReadCount
    {
        return $this->app->make(ReadMeter::class)->measure('test', $call)->counts;
    }
}
