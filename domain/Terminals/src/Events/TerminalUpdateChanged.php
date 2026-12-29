<?php

declare(strict_types=1);

namespace Domain\Terminals\Events;

use App\Engine\Sessions\Events\DriverRunSessionEvent;
use App\Engine\Sessions\Events\DriverRunShownEvent;
use App\Engine\Sessions\Events\DriverRunStateEvent;
use Domain\Core\Agents\InboxSubject;
use Domain\Terminals\Resources\TerminalChatResource;

/**
 * A terminal stands differently with the files of the journal, which its chat shows above the messages.
 */
final readonly class TerminalUpdateChanged implements DriverRunSessionEvent, DriverRunShownEvent, DriverRunStateEvent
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
