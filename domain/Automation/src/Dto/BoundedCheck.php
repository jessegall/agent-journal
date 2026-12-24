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
        return 'journal-check-'.Str::lower((string) Str::ulid());
    }
}
