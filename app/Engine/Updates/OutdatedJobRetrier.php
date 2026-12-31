<?php

declare(strict_types=1);

namespace App\Engine\Updates;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\Builder;

/**
 * Queues the jobs again that a worker of the version before could not read, as the new version had written them.
 */
final readonly class OutdatedJobRetrier
{
    /**
     * What PHP reports when a worker reads a job of a class it knows in another shape, or not at all.
     */
    private const array UNREADABLE = ['Cannot create dynamic property', 'incomplete object'];

    private const int RECENT_MINUTES = 60;

    private const int LIMIT = 500;

    public function __construct(private ConnectionInterface $database, private Kernel $console) {}

    /**
     * Queues them once each: a job that is queued again is no longer a failed one.
     */
    public function retry(): void
    {
        $ids = $this->database->table('failed_jobs')
            ->where('failed_at', '>=', now()->subMinutes(self::RECENT_MINUTES))
            ->where(self::whereUnreadable(...))
            ->limit(self::LIMIT)
            ->pluck('uuid')
            ->all();

        if ($ids !== []) {
            $this->console->call('queue:retry', ['id' => $ids]);
        }
    }

    /**
     * Keeps the failed jobs with one of those reports.
     */
    private static function whereUnreadable(Builder $jobs): void
    {
        foreach (self::UNREADABLE as $report) {
            $jobs->orWhere('exception', 'like', "%{$report}%");
        }
    }
}
