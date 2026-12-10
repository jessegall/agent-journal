<?php

declare(strict_types=1);

namespace Domain\Problems\Commands\RecordProblemChange;

use App\Bus\Contracts\AdvisoryLock;
use Domain\Problems\Commands\Support\ProblemCommandHandler;
use Domain\Problems\Models\ProblemChange;

/**
 * Keeps the change under the installation's change lock, so each takes the next number.
 *
 * @deprecated
 */
final readonly class RecordProblemChangeHandler extends ProblemCommandHandler
{
    /**
     * The installation's one lock on numbering console changes.
     */
    private const string LOCK = 'journal.problem-changes';

    public function __construct(private AdvisoryLock $lock) {}

    public function handle(RecordProblemChangeCommand $command): void
    {
        $transition = $command->transition();

        $this->lock->lock(self::LOCK, fn () => ProblemChange::createForTransition($transition));
    }
}
