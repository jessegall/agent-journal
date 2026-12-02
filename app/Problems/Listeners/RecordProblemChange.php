<?php

declare(strict_types=1);

namespace App\Problems\Listeners;

use App\Bus\AdvisoryLock;
use App\Bus\Attributes\Listeners\InCommandTransaction;
use App\Bus\Contracts\Events\Listener;
use App\Problems\Contracts\ProblemTransitionEvent;
use App\Problems\Models\ProblemChange;

/**
 * Numbers each problem change for the browser to replay, in the transaction that made it, under the installation's
 * change lock; a rolled-back change leaves no number behind.
 */
#[InCommandTransaction]
final readonly class RecordProblemChange implements Listener
{
    /**
     * The installation's one lock on numbering console changes.
     */
    private const string LOCK = 'journal.problem-changes';

    public function __construct(private AdvisoryLock $lock) {}

    public function handle(ProblemTransitionEvent $event): void
    {
        $this->lock->lock(
            self::LOCK,
            fn () => ProblemChange::create(ProblemChange::resolveNextSequence(), $event->transition()),
        );
    }
}
