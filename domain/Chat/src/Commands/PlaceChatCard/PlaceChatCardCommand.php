<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\PlaceChatCard;

use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Http\Enums\CardPlace;
use Domain\Chat\Commands\ChatCommand;

/**
 * Opens a floating card of the chat at another place for the actor, in every chat.
 *
 * @extends ChatCommand<null>
 */
final readonly class PlaceChatCardCommand extends ChatCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(public string $cardKey, public CardPlace $place) {}
}
