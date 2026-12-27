<?php

declare(strict_types=1);

namespace Domain\Terminals\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What the journal last confirmed about a run on a connected machine.
 */
enum MachineAgentState: string
{
    use ComparesSelf;

    case Preparing = 'preparing';
    case Ready = 'ready';
    case Running = 'running';
    case Moving = 'moving';
    case Stopping = 'stopping';
    case Stopped = 'stopped';
    case ReadyToMerge = 'ready_to_merge';
    case Refused = 'refused';

    /**
     * The status shown beside the agent's name on the machine.
     */
    public function label(): string
    {
        return match ($this) {
            self::Preparing, self::Ready => __('terminals.machines.agent_preparing'),
            self::Running => __('terminals.machines.agent_running'),
            self::Moving => __('terminals.machines.agent_moving'),
            self::Stopping => __('terminals.machines.agent_stopping'),
            self::Stopped => __('terminals.machines.agent_stopped'),
            self::ReadyToMerge => __('terminals.machines.agent_ready_to_merge'),
            self::Refused => __('terminals.machines.agent_refused'),
        };
    }
}
