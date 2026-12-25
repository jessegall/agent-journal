<?php

declare(strict_types=1);

namespace Domain\Automation\Dto;

use App\Engine\Data\JournalDto;
use Domain\Automation\Data\CheckResultData;
use Illuminate\Support\Str;

/**
 * The command of a check with the time it may take, for every place that runs one.
 */
final class BoundedCheck extends JournalDto
{
    /**
     * How long, in seconds, the command may run.
     */
    public const int SECONDS = 30;

    /**
     * How long, in seconds, the job of a check may take: its image may take 1,800 to build, and the command runs after it.
     * The locks and the reservation below are worked out from it, so none of them ends while the job still runs.
     */
    public const int JOB_SECONDS_LIMIT = 2_000;

    /**
     * How long, in seconds, a lock keeps a second run of a check away; the lock of a lost job opens after it.
     */
    public const int LOCK_SECONDS_LIMIT = self::JOB_SECONDS_LIMIT + 100;

    /**
     * How long, in seconds, a check stays reserved for one job. A lost job is replaced after it, when its lock is open.
     */
    public const int RESERVATION_SECONDS_LIMIT = self::LOCK_SECONDS_LIMIT + 100;

    /**
     * How long, in seconds, the secrets of a check may stay on the disk: the command with the start of its container.
     */
    public const int SECRETS_SECONDS_LIMIT = 300;

    /**
     * How the names of the containers that run a check start, and of their folders.
     */
    public const string NAME_PREFIX = 'journal-check-';

    /**
     * What the shell ends with when the time was over.
     */
    private const int TIMED_OUT = 124;

    /**
     * @param  string  $word  the command as one word of the shell
     */
    public function __construct(public readonly string $word) {}

    /**
     * The line that runs the command and ends it when its time is over.
     */
    public function line(): string
    {
        return 'exec timeout --kill-after=2s '.self::SECONDS."s sh -c {$this->word}";
    }

    /**
     * How the line ended.
     */
    public static function resultOf(int $code, string $output): CheckResultData
    {
        if ($code === self::TIMED_OUT) {
            return CheckResultData::timedOut($output);
        }

        return CheckResultData::exited($code, $output);
    }

    /**
     * A new name for the container a check runs in.
     */
    public static function containerName(): string
    {
        return self::NAME_PREFIX.Str::lower((string) Str::ulid());
    }
}
