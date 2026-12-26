<?php

declare(strict_types=1);

namespace App\Engine\States\Commands\MarkToolCardsStale;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\States\Models\ToolCard;

#[Handles(MarkToolCardsStaleCommand::class)]
final readonly class MarkToolCardsStaleHandler extends CommandHandler
{
    /**
     * Marks the cards of all actors.
     */
    public function handle(MarkToolCardsStaleCommand $command): void
    {
        ToolCard::markAllStale();
    }
}
