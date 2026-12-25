<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Http\Data\ListItemGroupData;
use App\Http\Pages\Contracts\ListedStatus;
use Override;

/**
 * What a main agent does now, whichever chat it is in: it works on a turn, is there to work, or is away.
 */
enum MainAgentStatus: string implements ListedStatus
{
    use ComparesSelf;

    case Working = 'working';
    case Idle = 'idle';
    case Offline = 'offline';

    /**
     * The word that names it, the same as on the agent's chat and in the list of its subagents.
     */
    public function label(): string
    {
        return match ($this) {
            self::Working => SubagentStatus::Running->label(),
            self::Idle => RestingStatus::Idle->label(),
            self::Offline => RestingStatus::Offline->label(),
        };
    }

    /**
     * The group the agents that do this stand in.
     */
    #[Override]
    public function group(): ListItemGroupData
    {
        return ListItemGroupData::ofStatus($this, $this->label(), self::cases(), false);
    }
}
