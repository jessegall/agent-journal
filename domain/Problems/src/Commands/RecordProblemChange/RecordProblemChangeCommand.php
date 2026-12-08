<?php

declare(strict_types=1);

namespace Domain\Problems\Commands\RecordProblemChange;

use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Attributes\HandledBy;
use App\Bus\Enums\CommandEntry;
use Domain\Problems\Dtos\ProblemTransition;
use Domain\Problems\Enums\ProblemTransitionType;
use Domain\Problems\ProblemCommand;

/**
 * Numbers a problem change for the browser to replay. Only the listener of problem transitions runs it, in the
 * transaction that made the change, so a rolled-back change leaves no number behind.
 *
 * @extends ProblemCommand<null>
 */
#[HandledBy(RecordProblemChangeHandler::class)]
#[CommandEntryAttribute(CommandEntry::Application, 'fact delivery')]
final readonly class RecordProblemChangeCommand extends ProblemCommand
{
    public function __construct(
        public ProblemTransitionType $type,
        public string|null $problemId = null,
        public string|null $label = null,
    ) {}

    public static function of(ProblemTransition $transition): self
    {
        return new self($transition->type, $transition->problemId, $transition->label);
    }

    /**
     * The change as the problem change model takes it.
     */
    public function transition(): ProblemTransition
    {
        return new ProblemTransition($this->problemId, $this->type, $this->label);
    }
}
