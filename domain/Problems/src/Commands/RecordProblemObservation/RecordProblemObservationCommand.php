<?php

declare(strict_types=1);

namespace Domain\Problems\Commands\RecordProblemObservation;

use App\Bus\Attributes\HandledBy;
use Domain\Problems\Data\ProblemObservation;
use Domain\Problems\Data\ProblemSubject;
use Domain\Problems\ProblemCommand;

/**
 * Records what a source saw of a subject on its active problem, opening the problem the first time; only recording
 * browser errors and reconciling a problem run it.
 *
 * @extends ProblemCommand<null>
 */
#[HandledBy(RecordProblemObservationHandler::class)]
final readonly class RecordProblemObservationCommand extends ProblemCommand
{
    public function __construct(public ProblemObservation $observation) {}

    /**
     * The subject the observation is about.
     */
    public function subject(): ProblemSubject
    {
        return $this->observation->subject;
    }
}
