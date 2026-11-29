<?php

declare(strict_types=1);

namespace Tests\Fixtures\PhpStan\HandlerRunsCommand;

use Closure;

/**
 * A typed read budget whose run has nothing to do with the bus.
 */
final readonly class FixtureReadBudget
{
    public function run(Closure $read): mixed
    {
        return $read();
    }
}
