<?php

declare(strict_types=1);

namespace App\Engine\Domains\Attributes;

use Attribute;

/**
 * A job the clock runs, every so many minutes while its domain runs.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class RunEvery
{
    /**
     * @param  int<1, 59>  $minutes
     */
    public function __construct(public int $minutes) {}
}
