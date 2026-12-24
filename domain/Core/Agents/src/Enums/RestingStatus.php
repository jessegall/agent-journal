<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Enums;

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
     * The word the user sees for it.
     */
    public function label(): string
    {
        return match ($this) {
            self::Idle => __('agents.resting_status.idle'),
            self::Starting => __('agents.resting_status.starting'),
            self::Waiting => __('agents.resting_status.waiting'),
            self::Offline => __('agents.resting_status.offline'),
        };
    }
}
