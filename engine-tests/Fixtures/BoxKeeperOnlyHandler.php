<?php

declare(strict_types=1);

namespace EngineTests\Fixtures;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;

#[Handles(BoxKeeperOnlyCommand::class)]
final readonly class BoxKeeperOnlyHandler extends CommandHandler
{
    /**
     * Takes the box keeper running the command, and does nothing more.
     */
    public function handle(BoxKeeper $actor): void {}
}
