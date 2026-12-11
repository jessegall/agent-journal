<?php

declare(strict_types=1);

namespace EngineTests\Fixtures;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;

#[Handles(ShelfKeeperOnlyCommand::class)]
final readonly class ShelfKeeperOnlyHandler extends CommandHandler
{
    /**
     * Takes the shelf keeper running the command, and does nothing more.
     */
    public function handle(ShelfKeeper $actor): void {}
}
