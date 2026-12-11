<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Sessions\Events\HookCalled;
use App\Engine\States\Enums\HookMoment;
use Domain\Chat\ChatStore;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Enums\ChatMarkType;
use PhpOption\Option;

/**
 * Draws a mark in the chat a run works for: the tool the agent is using, and done when it stops.
 */
final readonly class MarkToolUse
{
    public function __construct(private ChatStore $chats) {}

    /**
     * Creates a chat mark for a tool an agent asks to use in a chat, unless its turn was stopped.
     */
    public function handle(HookCalled $call): void
    {
        $chat = ChatStore::chatIdOfSubject($call->subject)->filterNot($this->chats->isTurnStoppedIn(...));

        foreach ($chat as $inboxId) {
            foreach (self::markTypeOf($call->event) as $type) {
                $mark = new CreateChatMarkData($inboxId, $type, $call->toolName);
                $this->chats->createMark($call->actorId, $mark);
            }
        }
    }

    /**
     * The mark a hook moment shows: using a tool; none for any other moment, as a turn ends with the agent's reply.
     *
     * @return Option<ChatMarkType>
     */
    private static function markTypeOf(string $event): Option
    {
        $type = match (HookMoment::tryFrom($event)) {
            HookMoment::ToolRequested => ChatMarkType::Using,
            default => null,
        };

        return Option::fromValue($type);
    }
}
