<?php

declare(strict_types=1);

namespace Domain\Delegation\Jobs;

use App\Engine\Bus\Contracts\Job;
use App\Engine\States\EventDelivery;

/**
 * Gives an agent's stack the work of starting a child agent.
 */
final readonly class RequestChildStart implements Job
{
    public function __construct(
        public string $actorId,
        public string $inboxId,
        public string $requestId,
        public int $version,
    ) {}

    /**
     * Delivers the request once the chosen agent has its root states.
     */
    public function handle(EventDelivery $delivery): void
    {
        $delivery->toActor($this->actorId, $this);
    }
}
