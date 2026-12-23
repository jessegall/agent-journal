<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\OpenChatPin;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Chat\Exceptions\ChatPinRefused;
use Domain\Chat\Models\ChatPin;
use Domain\Chat\Policies\ChatPolicy;
use Domain\Core\Inboxes\Contracts\InboxContract;

#[Handles(OpenChatPinCommand::class)]
final readonly class OpenChatPinHandler extends CommandHandler
{
    public function __construct(private ChatPolicy $policy) {}

    /**
     * Records the opening, also for someone who only reads along in the chat.
     */
    public function handle(InboxContract $chat, ChatPin $pin, Actor $actor): void
    {
        if (! $this->policy->view($chat->id)) {
            throw ChatPinRefused::wrongChat();
        }

        $pin->openFor($chat, $actor);
    }
}
