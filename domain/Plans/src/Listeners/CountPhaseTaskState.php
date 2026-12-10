<?php

declare(strict_types=1);

namespace Domain\Plans\Listeners;

use App\Bus\Attributes\Listeners\InCommandTransaction;
use App\Bus\Contracts\TransactionResultListener;
use Domain\Plans\Commands\CountPhaseTaskProgress\CountPhaseTaskProgressCommand;
use Domain\Tasks\Contracts\TaskStateEvent;
use Generator;

// ----------[ Attributes ]----------

/**
 * @deprecated
 */
#[InCommandTransaction]

/**
 * Counts a task's change of state into the phase holding it and its plan, inside the transaction that changed the
 * task; a task that kept its state counts nothing.
 */
final readonly class CountPhaseTaskState implements TransactionResultListener
{
    /**
     * @return Generator<int, CountPhaseTaskProgressCommand, mixed, void>
     */
    public function handle(TaskStateEvent $event): Generator
    {
        $enteredState = $event->enteredState();

        $hasMoved = $event->previousStatus !== $enteredState;

        if ($hasMoved) {
            yield new CountPhaseTaskProgressCommand($event->taskId, $event->previousStatus, $enteredState);
        }
    }
}
