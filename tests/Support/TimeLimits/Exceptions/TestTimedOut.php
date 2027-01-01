<?php

declare(strict_types=1);

namespace Tests\Support\TimeLimits\Exceptions;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use RuntimeException;
use Tests\Support\TimeLimits\TimeLimitStage;

/**
 * A test ran past its time limit and was stopped, so one hanging test cannot stall the run.
 */
final class TestTimedOut extends RuntimeException
{
    /**
     * The words of each message that say which part ran out of time.
     */
    private const string DURING_SETUP = 'Preparing %s took longer than';

    private const string DURING_TEST = '%s ran longer than its';

    private const string DURING_CHECKS = 'The checks after %s took longer than';

    public static function after(string $test, int $seconds): self
    {
        $start = sprintf(self::DURING_TEST, $test);

        return new self("{$start} {$seconds} second limit; make it faster, or give it #[TimeLimit] with a reason.");
    }

    public static function preparing(string $test, int $seconds): self
    {
        $start = sprintf(self::DURING_SETUP, $test);

        return new self("{$start} {$seconds} seconds; something it sets up is waiting.");
    }

    public static function checking(string $test, int $seconds): self
    {
        $start = sprintf(self::DURING_CHECKS, $test);

        return new self("{$start} {$seconds} seconds; one of them is waiting.");
    }

    /**
     * The part that ran out of time in the report of a failed test; none when it failed for another reason.
     *
     * @return Option<TimeLimitStage>
     */
    public static function stageIn(string $report): Option
    {
        $stages = [
            self::DURING_SETUP => TimeLimitStage::Setup,
            self::DURING_TEST => TimeLimitStage::Test,
            self::DURING_CHECKS => TimeLimitStage::Checks,
        ];

        foreach ($stages as $words => $stage) {
            $pattern = str_replace('%s', '\\S+(?: with data set [^\\n]*?)?', preg_quote($words, '~'));

            if (str_contains($report, self::class) && preg_match("~{$pattern}~", $report) === 1) {
                return new Some($stage);
            }
        }

        return new None();
    }
}
