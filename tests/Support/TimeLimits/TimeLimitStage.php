<?php

declare(strict_types=1);

namespace Tests\Support\TimeLimits;

/**
 * The part of a test that ran out of time, in the words a summary uses.
 */
enum TimeLimitStage: string
{
    case Setup = 'in setup';
    case Test = 'in the test';
    case Checks = 'in the checks after it';
}
