<?php

declare(strict_types=1);

namespace Domain\Chat\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * How the agent of a chat is while it runs no turn.
 */
enum RestingStatus
{
    use ComparesSelf;

    case Idle;
    case Starting;
    case Waiting;
    case Offline;

    /**
     * What the chat says of it.
     */
    public function label(): string
    {
        return match ($this) {
            self::Idle => __('chat.agent_bar.idle'),
            self::Starting => __('chat.agent_bar.starting'),
            self::Waiting => __('chat.agent_bar.waiting_label'),
            self::Offline => __('chat.agent_bar.offline'),
        };
    }
}
