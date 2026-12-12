<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Sessions\Events\HookCalled;
use App\Engine\States\Enums\HookType;
use Domain\Chat\ChatSubject;
use Domain\Chat\Commands\CreateChatMark\CreateChatMarkCommand;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Enums\ChatMarkType;
use Domain\Chat\Models\ChatMark;
use PhpOption\Option;

/**
 * Draws a mark in the chat a run works for: the tool the agent is using, and done when it stops.
 */
final readonly class MarkToolUse
{
    private const string DETAIL_LABEL = 'About';

    public function __construct(private CommandBus $commands) {}

    /**
     * Creates a chat mark for a tool an agent asks to use in a chat, unless its turn was stopped.
     */
    public function handle(HookCalled $call): void
    {
        $chat = ChatSubject::chatIdOf($call->subject)->filterNot(ChatMark::isTurnStoppedIn(...));

        foreach ($chat as $inboxId) {
            foreach (self::markTypeOf($call->event) as $type) {
                $details = self::detailsOf($call);
                $data = new CreateChatMarkData($type, $call->toolName, details: $details);
                $this->commands->dispatch(
                    new CreateChatMarkCommand($call->actorId, $inboxId, $data, $call->toolCallId()),
                );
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
        $type = match (HookType::tryFrom($event)) {
            HookType::ToolRequested => ChatMarkType::Using,
            default => null,
        };

        return Option::fromValue($type);
    }

    /**
     * The mark's details: the few words of the tool's input that say what the call does; none when it says nothing.
     *
     * @return array<string, string>
     */
    private static function detailsOf(HookCalled $call): array
    {
        if ($call->detail->isEmpty()) {
            return [];
        }

        return [self::DETAIL_LABEL => $call->detail->get()];
    }
}
