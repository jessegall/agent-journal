<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\CommandReturns;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * Finds a shelf.
 */
#[Handles(FindShelfCommand::class)]
final readonly class FindShelfHandler
{
    /**
     * The shelf; none when there is none.
     *
     * @return Option<Shelf>
     */
    public function handle(): Option
    {
        return new None();
    }
}
