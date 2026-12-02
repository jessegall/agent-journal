<?php

declare(strict_types=1);

namespace App\Support\Execution;

use App\Bus\Contracts\Pipable;
use App\Processes\Data\ExecutionContext;
use App\Processes\Data\PlanStep;
use App\Processes\Enums\ExitStatus;
use App\Processes\Execution\RunState;
use App\Processes\Pipes\Supervision\NegateStep;
use App\Processes\Pipes\Supervision\RefuseStep;
use App\Processes\Pipes\Supervision\RunShell;
use App\Processes\Pipes\Supervision\RunSubshell;
use App\Processes\Pipes\Supervision\SkipStoppedStep;
use App\Shell\Enums\StepType;
use App\Support\Pipelines\RunConditionalPipeline;
use App\Support\Pipelines\RunInBackgroundPipeline;
use App\Support\Pipelines\RunInOrderPipeline;
use App\Support\Pipelines\RunPartPipeline;
use App\Support\Pipelines\RunPipedCommandsPipeline;

/**
 * One step of a plan about to run, in the shell context it runs in, with the run's state.
 */
final readonly class PendingStep
{
    public function __construct(public PlanStep $step, public ExecutionContext $context, public RunState $state) {}

    /**
     * The pipe or pipeline that runs this kind of step; every step of a stopped run is skipped.
     *
     * @return class-string<Pipable>
     */
    public function runner(): string
    {
        if ($this->state->stop->isRequested()) {
            return SkipStoppedStep::class;
        }

        return match ($this->step->type) {
            StepType::Sequence, StepType::Group => RunInOrderPipeline::class,
            StepType::AndList, StepType::OrList => RunConditionalPipeline::class,
            StepType::Negation => NegateStep::class,
            StepType::Subshell => RunSubshell::class,
            StepType::Shell => RunShell::class,
            StepType::Pipeline => RunPipedCommandsPipeline::class,
            StepType::Background => RunInBackgroundPipeline::class,
            StepType::Builtin, StepType::Command => RunPartPipeline::class,
            StepType::Substitution => RefuseStep::class,
        };
    }

    public function firstChild(): self
    {
        return clone ($this, ['step' => $this->step->children[0]]);
    }

    /**
     * The shell's inner step, run with the shell's positional parameters.
     */
    public function innerShell(): self
    {
        return new self(
            $this->step->innerShell(),
            $this->context->withPositional($this->step->positional),
            $this->state,
        );
    }

    public function inOrder(): PendingSteps
    {
        return PendingSteps::inOrder(
            $this->step->children,
            new StepOutcome(ExitStatus::Success->status(), $this->context),
            $this->state,
        );
    }

    /**
     * The steps after the first of an && or || list, with the first's outcome to decide on.
     */
    public function conditionalAfter(StepOutcome $first): PendingSteps
    {
        return PendingSteps::conditional(
            array_slice($this->step->children, 1),
            $first,
            $this->state,
            $this->step->type === StepType::AndList,
        );
    }

    public function part(): PendingPart
    {
        return new PendingPart($this->step, $this->context, $this->state, $this->step->children, []);
    }
}
