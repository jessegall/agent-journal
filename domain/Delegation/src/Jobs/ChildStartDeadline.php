<?php

declare(strict_types=1);

namespace Domain\Delegation\Jobs;

use App\Engine\Bus\Contracts\RecoverableJob;
use App\Engine\States\EventDelivery;
use Carbon\CarbonImmutable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Delivers the deadline of a child start to the actor waiting to take it.
 */
final class ChildStartDeadline implements RecoverableJob, ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly string $actorId,
        public readonly string $requestId,
        public readonly int $version,
        CarbonImmutable $at,
    ) {
        $this->delay($at);
    }

    /**
     * Delivers the deadline to the named actor's stack.
     */
    public function handle(EventDelivery $delivery): void
    {
        $delivery->toActor($this->actorId, $this);
    }
}
