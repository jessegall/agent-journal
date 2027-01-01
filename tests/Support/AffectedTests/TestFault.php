<?php

declare(strict_types=1);

namespace Tests\Support\AffectedTests;

use App\Engine\Options\Option;
use Tests\Support\TimeLimits\TimeLimitStage;

/**
 * A test a run of PHPUnit reports as failed, with the part that ran out of time when that is why.
 */
final readonly class TestFault
{
    /**
     * @param  string  $test  the class and the method, with the set of data it ran with
     * @param  Option<TimeLimitStage>  $ranOutIn
     */
    public function __construct(public string $test, public Option $ranOutIn) {}

    /**
     * Whether it ran out of time.
     */
    public function isOutOfTime(): bool
    {
        return $this->ranOutIn->isDefined();
    }
}
