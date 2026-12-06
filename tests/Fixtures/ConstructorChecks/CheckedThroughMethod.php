<?php

declare(strict_types=1);

namespace Tests\Fixtures\ConstructorChecks;

use Spatie\LaravelData\Data;

final class CheckedThroughMethod extends Data
{
    public function __construct(public readonly int $count)
    {
        CheckedService::assertPositive($count);
    }
}
