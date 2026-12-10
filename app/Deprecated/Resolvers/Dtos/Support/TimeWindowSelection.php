<?php

declare(strict_types=1);

namespace App\Deprecated\Resolvers\Dtos\Support;

use Carbon\CarbonImmutable;

/**
 * The window of time a caller asks about, from its start until its end.
 *
 * @deprecated
 */
final readonly class TimeWindowSelection
{
    public function __construct(public CarbonImmutable $from, public CarbonImmutable $until) {}
}
