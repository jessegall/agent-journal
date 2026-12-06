<?php

declare(strict_types=1);

namespace Domain\Problems\Listeners;

use App\Bus\AdvisoryLock;
use App\Bus\Attributes\Listeners\InCommandTransaction;
use App\Bus\Contracts\Events\Listener;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Problems\Contracts\ProblemTransitionEvent;
use Domain\Problems\Models\ProblemChange;
use Domain\Problems\Resolvers\ProblemChangeResolver;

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

    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private ProblemChangeResolver $change,

        // ----------[ Dependencies ]----------

        private AdvisoryLock $lock,

    ) {}

    public function handle(ProblemTransitionEvent $event): void
    {
        $this->lock->lock(
            self::LOCK,
            fn () => ProblemChange::create($this->change->nextSequence()->resolve(), $event->transition()),
        );
    }
}
