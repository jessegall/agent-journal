<?php

declare(strict_types=1);

namespace Domain\Chat\Dtos\Support;

use App\Agents\Dtos\AgentSessionDisplay;
use App\Agents\Enums\AgentPresence;
use App\Deprecated\Drivers\DriverKey;
use App\Deprecated\Sessions\Support\StartProfileKey;
use App\Deprecated\Support\Assign\AssigneeIdentity;
use Domain\Chat\Enums\AgentAction;
use Domain\Chat\Support\AgentStatus;

/**
 * One agent as its views show it: whether it is retired or runs a session, the driver, model and effort that
 * session runs on, the actions it offers now, its project and the status all its views show.
 *
 * @deprecated
 */
final readonly class ChatAgent
{
    /**
     * @param  list<AgentAction>  $actions
     */
    public function __construct(
        public string $agentId,
        public string $name,
        public StartProfileKey|null $profileKey,
        public AssigneeIdentity $assignee,
        public bool $isRetired,
        public AgentPresence $presence,
        public AgentSessionDisplay $sessionDetails,
        public array $actions,
        public AgentStatus $status,
        public DriverKey|null $sessionDriver = null,
        public bool $canDispatch = false,
        public bool $canDispatchNative = false,
    ) {}
}
