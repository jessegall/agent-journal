<?php

declare(strict_types=1);

namespace Domain\Chat\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Chat\Data\ChatAgentMarkData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * How a chat stands in the tabs and in the list of chats: waiting for the viewer, or else as its agent is.
 */
#[TypeScript]
enum ChatTabStatus: string
{
    use ComparesSelf;

    case Waiting = 'waiting';
    case Working = 'working';
    case Idle = 'idle';
    case Offline = 'offline';

    /**
     * How a chat with the agent stands; none for one without an agent that does not wait either.
     *
     * @param  bool  $isWaiting  whether a card docked in the chat waits for the viewer
     * @param  Option<ChatAgentMarkData>  $agent
     * @return Option<self>
     */
    public static function ofChat(bool $isWaiting, Option $agent): Option
    {
        if ($isWaiting) {
            return new Some(self::Waiting);
        }

        return $agent->map(static fn (ChatAgentMarkData $mark): self => self::ofAgent($mark->status));
    }

    /**
     * How a chat stands that only its agent decides about.
     */
    private static function ofAgent(ChatAgentStatus $status): self
    {
        return match ($status) {
            ChatAgentStatus::Working => self::Working,
            ChatAgentStatus::Idle => self::Idle,
            ChatAgentStatus::Offline => self::Offline,
        };
    }
}
