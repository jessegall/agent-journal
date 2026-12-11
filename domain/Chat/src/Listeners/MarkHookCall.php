<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Actors\KeyedActor;
use App\Engine\Sessions\Events\HookCalled;
use Domain\Chat\ChatStore;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Enums\ChatMarkType;

/**
 * Draws a mark in the chat a run works for: the tool the agent is using, and done when it stops.
 */
final readonly class MarkHookCall
{
    private const string INBOX_PREFIX = 'inbox:';

    public function __construct(private ChatStore $chats) {}

    /**
     * Creates a chat mark for a hook call made in an inbox's session.
     */
    public function handle(HookCalled $call): void
    {
        if (! str_starts_with($call->subject, self::INBOX_PREFIX)) {
            return;
        }

        $type = match ($call->event) {
            'PreToolUse' => ChatMarkType::Using,
            'Stop' => ChatMarkType::Done,
            default => null,
        };

        if ($type === null) {
            return;
        }

        $prefixLength = strlen(self::INBOX_PREFIX);
        $inboxId = substr($call->subject, $prefixLength);
        $mark = new CreateChatMarkData($inboxId, $type, $call->toolName);
        $this->chats->createMark(new KeyedActor($call->actorId), $mark);
    }
}
