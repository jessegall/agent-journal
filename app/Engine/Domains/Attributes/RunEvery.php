<?php

declare(strict_types=1);

namespace App\Engine\Domains\Attributes;

use Attribute;

/**
 * A job the clock runs while its domain runs: every so many minutes, each hour or once a day, also after a sleep.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class RunEvery
{
    /**
     * @param  int<1, 60>|1440  $minutes  60 is each hour, 1440 once a day
     */
    public function __construct(public int $minutes) {}
}
