<?php

declare(strict_types=1);

namespace Domain\Problems\Listeners;

use App\Bus\Attributes\Listeners\InCommandTransaction;
use App\Bus\Contracts\TransactionResultListener;
use Domain\Problems\Commands\RecordProblemChange\RecordProblemChangeCommand;
use Domain\Problems\Contracts\ProblemTransitionEvent;

/**
 * Numbers each problem change for the browser to replay, in the transaction that made it.
 *
 * @deprecated
 */
#[InCommandTransaction]
final readonly class RecordProblemChange implements TransactionResultListener
{
    public function handle(ProblemTransitionEvent $event): RecordProblemChangeCommand
    {
        return RecordProblemChangeCommand::of($event->transition());
    }
}
