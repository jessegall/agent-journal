<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

use App\Engine\Bus\Contracts\BusMessage;
use Domain\Core\Agents\Enums\RequiredAction;

/**
 * An agent's turn ended with a message still open, after every refusal of its stop was given.
 */
final readonly class UnansweredStopsPassed implements BusMessage
{
    /**
     * @param  string  $actorId  the agent
     * @param  string  $recipientId  who wrote the message and waits
     * @param  string  $chat  the name of the chat
     * @param  RequiredAction  $action  what is still to be done
     * @param  string  $occurrence  names the open message and recipient, so they are told once
     * @param  string  $messageId  the open message
     */
    public function __construct(
        public string $actorId,
        public string $recipientId,
        public string $chat,
        public RequiredAction $action,
        public string $occurrence,
        public string $messageId,
    ) {}
}
