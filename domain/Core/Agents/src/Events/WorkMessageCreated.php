<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Core\Agents\Enums\WorkMessageType;

/**
 * An agent and its child agent, the agent the event names, wrote each other.
 */
final readonly class WorkMessageCreated implements AgentEvent
{
    /**
     * @param  string  $agentId
     * @param  string  $actorId
     * @param  int  $number
     * @param  string  $workMessageId
     * @param  string  $parentActorId
     * @param  string  $subject
     * @param  WorkMessageType  $type
     * @param  bool  $isNative  whether the driver ran the child agent
     * @param  Option<string>  $bulkId  the same for each message of one that went to several agents; none for one alone
     */
    public function __construct(
        public string $agentId,
        public string $actorId,
        public int $number,
        public string $workMessageId,
        public string $parentActorId,
        public string $subject,
        public WorkMessageType $type,
        public bool $isNative = false,
        public Option $bulkId = new None(),
    ) {}
}
