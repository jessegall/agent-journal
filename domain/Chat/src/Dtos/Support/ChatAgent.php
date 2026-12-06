<?php

declare(strict_types=1);

namespace Domain\Chat\Dtos\Support;

use App\Agents\Enums\AgentPresence;
use App\Drivers\DriverKey;
use App\Profiles\ProfileKey;
use App\Support\Assign\AssigneeIdentity;
use Domain\Chat\Enums\AgentAction;
use Domain\Chat\Support\AgentStatus;

/**
 * One agent as its views show it: whether it is retired or runs a session, the driver, model and effort that
 * session runs on, the actions it offers now, its project and the status all its views show.
 */
final readonly class ChatAgent
{
    /**
     * @param  list<AgentAction>  $actions
     */
    public function __construct(
        public string $agentId,
        public string $name,
        public ProfileKey $profileKey,
        public AssigneeIdentity $assignee,
        public bool $isRetired,
        public AgentPresence $presence,
        public string|null $sessionId,
        public array $actions,
        public AgentStatus $status,
        public DriverKey|null $sessionDriver = null,
        public string|null $sessionDriverLabel = null,
        public string|null $sessionModel = null,
        public string|null $sessionEffort = null,
        public bool $canDispatch = false,
        public bool $canDispatchNative = false,
    ) {}
}
