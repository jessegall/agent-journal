<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support\TimeLimits\Exceptions;

use RuntimeException;

/**
 * A test ran past its time limit and was stopped, so one hanging test cannot stall the run.
 */
final class TestTimedOut extends RuntimeException
{
    public static function after(string $test, int $seconds): self
    {
        return new self(
            sprintf(
                '%s ran longer than its %s second limit; make it faster, or give it #[TimeLimit] with a reason.',
                $test,
                $seconds,
            ),
        );
    }

    public static function preparing(string $test, int $seconds): self
    {
        return new self("Preparing {$test} took longer than {$seconds} seconds; something it sets up is waiting.");
    }
}
