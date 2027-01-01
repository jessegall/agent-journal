<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Listeners;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Sessions\Events\DriverRunEnded;
use App\Engine\Sessions\Events\HookCalled;
use Domain\Core\Agents\Contracts\SettledGoalSource;
use Domain\Core\Agents\Jobs\SettleHeldGoals;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Bus\Dispatcher;

/**
 * Looks on the queue for goals an agent left open once a turn of it is over.
 */
#[Scoped]
final readonly class SettleGoalsAtTurnEnd
{
    public function __construct(private Journal $journal, private Dispatcher $jobs) {}

    /**
     * Only the stop that ends a turn and a run that ended well count; a run that dropped out is started again instead.
     */
    public function handle(HookCalled|DriverRunEnded $event): void
    {
        if ($event instanceof HookCalled && (! $event->isStop() || ! $event->changesTurn)) {
            return;
        }

        if ($event instanceof DriverRunEnded && $event->droppedOut) {
            return;
        }

        if ($this->journal->extensions()->implementing(SettledGoalSource::class)->all() !== []) {
            $this->jobs->dispatch(new SettleHeldGoals($event->actorId));
        }
    }
}
