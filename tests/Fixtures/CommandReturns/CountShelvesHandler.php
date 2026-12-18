<?php

declare(strict_types=1);

namespace Tests\Fixtures\CommandReturns;

use App\Engine\Bus\Attributes\Handles;

/**
 * Counts the shelves.
 */
#[Handles(CountShelvesCommand::class)]
final readonly class CountShelvesHandler
{
    /**
     * How many there are.
     */
    public function handle(): int
    {
        return 0;
    }
}
