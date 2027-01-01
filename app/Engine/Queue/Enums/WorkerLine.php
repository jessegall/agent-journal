<?php

declare(strict_types=1);

namespace App\Engine\Queue\Enums;

/**
 * A line of jobs whose workers start when there is work and end when it is quiet, by the name of its queue connection.
 */
enum WorkerLine: string
{
    case Images = 'images';

    case Copies = 'copies';

    case Checks = 'checks';

    case SignIns = 'signins';

    case Long = 'long';

    case Files = 'files';

    case Demos = 'demos';

    /**
     * The queue of the copy workers that goes first: what a turn or a command of an agent waits for.
     */
    public const string AWAITED_QUEUE = 'awaited';

    /**
     * How long a worker stays without a job, in seconds, so jobs that follow each other share one.
     */
    private const int QUIET_SECONDS = 120;

    /**
     * How long a worker lives at most, in seconds; one that is busy ends after its job.
     */
    private const int LIFE_SECONDS = 3600;

    /**
     * How long one job may take, in seconds.
     */
    private const int JOB_SECONDS = 1830;

    /**
     * The most workers of the line that run at once in one container; images, copies and checks have several containers.
     */
    public function workerLimit(): int
    {
        return match ($this) {
            self::Files, self::Demos => 2,
            default => 1,
        };
    }

    /**
     * The queues of the line, the one that goes first in front.
     *
     * @return list<string>
     */
    public function queues(): array
    {
        return match ($this) {
            self::Long => ['long', 'screens'],
            self::Copies => [self::AWAITED_QUEUE, self::Copies->value],
            default => [$this->value],
        };
    }

    /**
     * The command of a worker of the line, which ends by itself once the line was quiet for a while.
     *
     * @return list<string>
     */
    public function workerCommand(): array
    {
        $queues = implode(',', $this->queues());

        return [
            'php',
            'artisan',
            'queue:work',
            $this->value,
            "--queue={$queues}",
            '--tries=1',
            '--timeout='.self::JOB_SECONDS,
            '--sleep=1',
            '--stop-when-empty-for='.self::QUIET_SECONDS,
            '--max-time='.self::LIFE_SECONDS,
        ];
    }
}
