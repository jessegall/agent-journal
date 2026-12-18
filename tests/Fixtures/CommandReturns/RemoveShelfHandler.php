<?php

declare(strict_types=1);

namespace Tests\Fixtures\CommandReturns;

use App\Engine\Bus\Attributes\Handles;

/**
 * Removes a shelf.
 */
#[Handles(RemoveShelfCommand::class)]
final readonly class RemoveShelfHandler
{
    /**
     * Removes it.
     */
    public function handle(): void {}
}
