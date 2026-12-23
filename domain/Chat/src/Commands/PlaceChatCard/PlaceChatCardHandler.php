<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\PlaceChatCard;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Chat\Models\ChatCardPlacement;

/**
 * Saves the place on the actor's placement of the card.
 */
#[Handles(PlaceChatCardCommand::class)]
final readonly class PlaceChatCardHandler extends CommandHandler
{
    /**
     * Opens the card at the place from now on.
     */
    public function handle(PlaceChatCardCommand $command, Actor $actor): void
    {
        ChatCardPlacement::forCard($command->cardKey, $actor)->moveTo($command->place);
    }
}
