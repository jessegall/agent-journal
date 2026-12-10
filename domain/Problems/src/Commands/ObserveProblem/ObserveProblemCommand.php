<?php

declare(strict_types=1);

namespace Domain\Problems\Commands\ObserveProblem;

use App\Bus\Attributes\HandledBy;
use Carbon\CarbonImmutable;
use Domain\Problems\Data\ProblemObservation;
use Domain\Problems\Data\ProblemSubject;
use Domain\Problems\Enums\ProblemReason;
use Domain\Problems\Enums\ProblemSeverity;
use Domain\Problems\ProblemCommand;

/**
 * Records a problem seen now on the active problem of its subject, made from the observation when it has none. Only
 * recording browser errors and reconciling a problem run it.
 *
 * @extends ProblemCommand<null>
 */
#[HandledBy(ObserveProblemHandler::class)]
final readonly class ObserveProblemCommand extends ProblemCommand
{
    public function __construct(
        public ProblemSubject $problemSubject,
        public ProblemSeverity $severity,
        public ProblemReason $reasonCode,
        public string $source,
        public string $since,
        public string $title,
        public string $reason,
        public string $advice,
        public string|null $runCommand = null,
        public string|null $targetRelease = null,
    ) {}

    /**
     * The command that records the observation.
     */
    public static function of(ProblemObservation $observation): self
    {
        return new self(
            $observation->subject,
            $observation->severity,
            $observation->reasonCode,
            $observation->source,
            $observation->since->toIso8601String(),
            $observation->title,
            $observation->reason,
            $observation->advice,
            $observation->command,
            $observation->targetRelease,
        );
    }

    /**
     * The subject whose active problem the observation goes on.
     */
    public function subject(): ProblemSubject
    {
        return $this->problemSubject;
    }

    /**
     * The problem as it was seen.
     */
    public function observation(): ProblemObservation
    {
        $since = CarbonImmutable::parse($this->since);

        return new ProblemObservation(
            $this->problemSubject,
            $this->severity,
            $this->source,
            $since,
            $this->title,
            $this->reasonCode,
            $this->reason,
            $this->advice,
            $this->runCommand,
            $this->targetRelease,
        );
    }
}
