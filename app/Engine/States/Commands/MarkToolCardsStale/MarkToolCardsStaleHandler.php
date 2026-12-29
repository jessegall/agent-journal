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
     * Marks the card of the actor, or those of all when it names none, and gives how many that are.
     */
    public function handle(MarkToolCardsStaleCommand $command): int
    {
        return ToolCard::markStale($command->actorId);
    }
}
