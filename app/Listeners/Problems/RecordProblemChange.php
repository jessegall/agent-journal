<?php

declare(strict_types=1);

namespace App\Listeners\Problems;

use App\Attributes\Listeners\InCommandTransaction;
use App\Contracts\Events\Listener;
use App\Models\Problems\ProblemChange;
use App\Problems\Contracts\ProblemTransitionEvent;
use App\Problems\ProblemChangeLock;

/**
 * Numbers each problem change for the browser to replay, in the transaction that made it, under the installation's
 * change lock; a rolled-back change leaves no number behind.
 */
#[InCommandTransaction]
final readonly class RecordProblemChange implements Listener
{
    public function __construct(private ProblemChangeLock $lock) {}

    public function handle(ProblemTransitionEvent $event): void
    {
        $this->lock->acquire();
        ProblemChange::create(ProblemChange::nextSequence(), $event->transition());
    }
}
