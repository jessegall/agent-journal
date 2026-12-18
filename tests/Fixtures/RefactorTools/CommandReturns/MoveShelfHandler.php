<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\CommandReturns;

use App\Engine\Bus\Attributes\Handles;

/**
 * Moves a shelf.
 */
#[Handles(MoveShelfCommand::class)]
final readonly class MoveShelfHandler
{
    /**
     * Moves it.
     */
    public function handle(): void {}
}
