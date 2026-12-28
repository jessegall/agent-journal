<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Jobs\Middleware;

use App\Engine\Drivers\Exceptions\DriverImagePreparing;
use Closure;
use Illuminate\Contracts\Queue\Factory;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Puts a job in line again when another worker builds the image it needs, so its own worker does other work meanwhile.
 */
final readonly class ReturnWhileImageIsBuilt
{
    /**
     * After how many seconds the job looks again.
     */
    public const int SECONDS_BETWEEN = 15;

    public function __construct(private Factory $queues) {}

    /**
     * Does the job, or has it done later on the connection it came from.
     *
     * @param  ShouldQueue&object{connection: string}  $job
     * @param  Closure(ShouldQueue): void  $next
     */
    public function handle(ShouldQueue $job, Closure $next): void
    {
        try {
            $next($job);
        } catch (DriverImagePreparing) {
            $this->queues->connection($job->connection ?? null)->later(self::SECONDS_BETWEEN, $job);
        }
    }
}
