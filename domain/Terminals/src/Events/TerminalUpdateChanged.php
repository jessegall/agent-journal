<?php

declare(strict_types=1);

namespace Domain\Terminals\Events;

use App\Engine\Sessions\Events\DriverRunShownEvent;
use Domain\Core\Agents\InboxSubject;
use Domain\Terminals\Models\TerminalChat;

/**
 * A terminal stands differently with the files of the journal, which its chat shows above the messages.
 */
final readonly class TerminalUpdateChanged implements DriverRunShownEvent
{
    public function __construct(
        public string $runId,
        public string $actorId,
        public string $subject,
    ) {}

    /**
     * The change of the terminal of the chat.
     */
    public static function of(TerminalChat $chat): self
    {
        return new self($chat->driver_run_id, $chat->agent_actor_id, InboxSubject::of($chat->inbox_id));
    }
}
