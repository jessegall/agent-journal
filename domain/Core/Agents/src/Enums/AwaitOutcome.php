<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What came of an agent's wait for a process: it is told when the process ends, or the process had ended already.
 */
enum AwaitOutcome
{
    use ComparesSelf;

    case Waiting;
    case Ended;

    /**
     * What the agent does now.
     */
    public function answer(): string
    {
        return match ($this) {
            self::Waiting => __('agents.mcp.tools.await_process.answer'),
            self::Ended => __('agents.mcp.tools.await_process.ended'),
        };
    }
}
