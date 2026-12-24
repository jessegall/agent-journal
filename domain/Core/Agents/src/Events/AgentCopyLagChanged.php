<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

use App\Engine\Drivers\Data\CopyLagData;

/**
 * The branch an agent's own copy was made from moved, or the copy caught up with it.
 */
final readonly class AgentCopyLagChanged implements AgentEvent
{
    /**
     * @param  string  $agentId
     * @param  string  $actorId
     * @param  int  $number
     * @param  CopyLagData  $lag
     * @param  bool  $hasNewSharedFiles  whether both sides changed a file they did not before
     */
    public function __construct(
        public string $agentId,
        public string $actorId,
        public int $number,
        public CopyLagData $lag,
        public bool $hasNewSharedFiles,
    ) {}
}
