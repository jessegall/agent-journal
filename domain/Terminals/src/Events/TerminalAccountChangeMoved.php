<?php

declare(strict_types=1);

namespace Domain\Terminals\Events;

use App\Engine\Sessions\Events\DriverRunSessionEvent;
use App\Engine\Sessions\Events\DriverRunShownEvent;
use App\Engine\Sessions\Events\DriverRunStateEvent;
use Domain\Core\Agents\Events\AgentChangeEvent;
use Domain\Core\Agents\InboxSubject;
use Domain\Terminals\Resources\TerminalChatResource;

/**
 * A terminal waits for something else before it goes on with the account chosen for its agent, or for nothing any more.
 */
final readonly class TerminalAccountChangeMoved implements
    AgentChangeEvent,
    DriverRunSessionEvent,
    DriverRunShownEvent,
    DriverRunStateEvent
{
    public function __construct(
        public string $runId,
        public string $actorId,
        public string $subject,
    ) {}

    /**
     * The change of the terminal of the chat.
     */
    public static function of(TerminalChatResource $chat): self
    {
        return new self($chat->driverRunId, $chat->agentActorId, InboxSubject::of($chat->inboxId));
    }
}
