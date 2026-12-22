<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\CreateChatPin;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Chat\Data\CreateChatPinData;
use Domain\Chat\Models\ChatPin;
use Domain\Chat\Support\PinSpaceReader;
use Domain\Core\Inboxes\Contracts\InboxContract;

#[Handles(CreateChatPinCommand::class)]
final readonly class CreateChatPinHandler extends CommandHandler
{
    public function __construct(private PinSpaceReader $spaces) {}

    /**
     * Creates the pin, or puts the one that opens the same first again.
     */
    public function handle(
        CreateChatPinCommand $command,
        Actor $actor,
        InboxContract $inbox,
        CreateChatPinData $data,
    ): ChatPin {
        $space = $this->spaces->spaceFor($actor, $inbox, $data->destination);

        foreach (ChatPin::query()->opening($command->inboxId, $data->destination)->option() as $pin) {
            $pin->pinAgain($actor, $space, $data);

            return $pin;
        }

        return ChatPin::create($actor, $inbox, $space, $data);
    }
}
