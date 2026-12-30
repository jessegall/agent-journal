<?php

declare(strict_types=1);

namespace Domain\Tasks\Listeners;

use App\Engine\Presence\Events\ActorPresenceSigned;
use App\Engine\Sessions\Events\DriverRunEnded;
use App\Engine\Sessions\Events\HookCalled;
use Domain\Core\Agents\Events\AgentTakesTasksAgain;
use Domain\Tasks\Jobs\SettleFreeAgent;
use Illuminate\Contracts\Bus\Dispatcher;

/**
 * Looks after an agent on the queue once a turn of it is over, it comes online or takes new tasks again.
 */
final readonly class SettleAgentAtTurnEnd
{
    public function __construct(private Dispatcher $jobs) {}

    /**
     * Only the stop that ends a turn counts; no other hook call does anything here.
     */
    public function handle(HookCalled|DriverRunEnded|ActorPresenceSigned|AgentTakesTasksAgain $event): void
    {
        if ($event instanceof HookCalled && (! $event->isStop() || ! $event->changesTurn)) {
            return;
        }

        $this->jobs->dispatch(new SettleFreeAgent($event->actorId));
    }
}
