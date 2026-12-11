<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Actors\KeyedActor;
use App\Engine\Sessions\Events\HookCalled;
use App\Engine\States\Enums\HookMoment;
use Domain\Chat\ChatStore;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Enums\ChatMarkType;
use PhpOption\Option;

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

        foreach (self::markTypeOf($call->event) as $type) {
            $inboxId = self::inboxIdOf($call->subject);
            $mark = new CreateChatMarkData($inboxId, $type, $call->toolName);
            $this->chats->createMark(new KeyedActor($call->actorId), $mark);
        }
    }

    /**
     * The mark a hook moment shows: using a tool, or done; none for any other moment.
     *
     * @return Option<ChatMarkType>
     */
    private static function markTypeOf(string $event): Option
    {
        $type = match (HookMoment::tryFrom($event)) {
            HookMoment::ToolRequested => ChatMarkType::Using,
            HookMoment::StopRequested => ChatMarkType::Done,
            default => null,
        };

        return Option::fromValue($type);
    }

    /**
     * The inbox a run's subject names.
     */
    private static function inboxIdOf(string $subject): string
    {
        $prefixLength = strlen(self::INBOX_PREFIX);

        return substr($subject, $prefixLength);
    }
}
