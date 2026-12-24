<?php

declare(strict_types=1);

namespace App\Engine\Http;

use Closure;

/**
 * Gives a request the time its longest work may take, so PHP does not end it halfway: a container it waits for would
 * then stay behind.
 */
final readonly class ExecutionLimit
{
    /**
     * What the work gets beside its own limit, in which it cleans up and says what went wrong.
     */
    private const int MARGIN_SECONDS = 10;

    /**
     * Does the work with at least so many seconds, and starts the request's own limit again after it. A command or a job
     * has no limit and keeps none.
     *
     * @template TResult
     *
     * @param  int  $seconds
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    public static function during(int $seconds, Closure $work): mixed
    {
        $limit = (int) ini_get('max_execution_time');

        if ($limit === 0) {
            return $work();
        }

        set_time_limit(max($limit, $seconds + self::MARGIN_SECONDS));

        try {
            return $work();
        } finally {
            set_time_limit($limit);
        }
    }
}
