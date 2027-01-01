<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\States;

use Acme\TestLibrary\Loans\Commands\BeginLoanStart\BeginLoanStartCommand;
use Acme\TestLibrary\Loans\Dto\LoanGoal;
use Acme\TestLibrary\Loans\Events\LoanGiven;
use Acme\TestLibrary\Loans\Events\LoanLeftOpen;
use Acme\TestLibrary\Loans\Events\LoanPauseChanged;
use Acme\TestLibrary\Loans\Events\LoanRequestCancelled;
use Acme\TestLibrary\Loans\Models\Loan;
use App\Engine\Drivers\HookCall;
use App\Engine\Goals\GoalCondition;
use App\Engine\Records\RecordReference;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\ForActor;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\Contracts\KnownFrameReader;
use App\Engine\States\Contracts\StateBuilder;
use App\Engine\States\Enums\HookType;
use App\Engine\States\HeldLine;
use App\Engine\States\StartWithHook;
use App\Engine\States\WakeLine;
use Domain\Core\Agents\AgentActorType;
use Domain\Core\Agents\AssignmentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Generator;

/**
 * Notifies an agent of the loan it was given and holds it to its loans when it wants to stop.
 */
#[State(AgentActorType::class, 'test-library-loans.root', isRoot: true)]
final class LoansRootState extends ActorState
{
    public function __construct(
        private readonly StateBuilder $states,
        private readonly KnownFrameReader $frames,
        private readonly AgentsApi $agents,
    ) {}

    // ----------[ Hooks ]----------

    /**
     * Starts the loan goal state when the agent stops with a loan of its own, and notes the loans it had a turn with.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, BeginLoanStartCommand|StartWithHook>
     */
    #[Hook(HookType::StopRequested)]
    public function onStopRequested(HookCall $call): Generator
    {
        yield from $this->beginLoans();

        if ($this->frames->holdersOf(LoanGoalState::class, [$this->actorId]) !== []) {
            return;
        }

        if (Loan::query()->heldByAnyOf([$this->actorId])->unreturned()->exists()) {
            yield new StartWithHook($this->states->build(LoanGoalState::class, [], $this->actorId));
        }
    }

    /**
     * Notes the loans the agent has a turn with.
     *
     * @return Generator<mixed, BeginLoanStartCommand>
     */
    #[Hook(HookType::PromptSubmitted)]
    public function onPromptSubmitted(): Generator
    {
        yield from $this->beginLoans();
    }

    // ----------[ Events ]----------

    /**
     * Wakes the agent for the loan it was given.
     *
     * @param  LoanGiven  $event
     * @return Generator<mixed, WakeLine>
     */
    #[ForActor('actorId')]
    public function onLoanGiven(LoanGiven $event): Generator
    {
        if ($event->actorId !== $this->actorId || ! $event->needsWake) {
            return;
        }

        foreach (Loan::findById($event->loanId) as $loan) {
            $isCurrent = $loan->holder_revision === $event->holderRevision && $loan->pause_reason->isEmpty();

            if ($isCurrent && GoalCondition::isMet($loan)) {
                $record = RecordReference::to(Loan::class, $loan->id);

                $instruction = LoanGoal::of($loan)->instruction();

                yield WakeLine::about($record, $instruction);
            }
        }
    }

    /**
     * Wakes the holder when its loan goes on.
     *
     * @param  LoanPauseChanged  $event
     * @return Generator<mixed, WakeLine>
     */
    #[ForActor('holderId')]
    public function onLoanPauseChanged(LoanPauseChanged $event): Generator
    {
        if ($event->holderId->select($this->actorId)->isEmpty()) {
            return;
        }

        foreach (Loan::findById($event->loanId) as $loan) {
            if (! $loan->isHeldBy($this->actorId) || $loan->pause_reason->isDefined() || ! GoalCondition::isMet($loan)) {
                continue;
            }

            $record = RecordReference::to(Loan::class, $loan->id);
            $filters = AssignmentFilters::handedTo($this->actorId)->about($record, $loan->holder_revision);

            if ($this->agents->findAssignments($filters)->isNotEmpty()) {
                continue;
            }

            $instruction = LoanGoal::of($loan)->instruction();

            yield WakeLine::about($record, $instruction);
        }
    }

    /**
     * Wakes the agent for a loan it left open.
     *
     * @param  LoanLeftOpen  $event
     * @return Generator<mixed, WakeLine>
     */
    #[ForActor('actorId')]
    public function onLoanLeftOpen(LoanLeftOpen $event): Generator
    {
        if ($event->actorId !== $this->actorId) {
            return;
        }

        foreach (Loan::findById($event->loanId) as $loan) {
            $record = RecordReference::to(Loan::class, $loan->id);

            $instruction = LoanGoal::of($loan)->instruction();

            yield WakeLine::about($record, $instruction);
        }
    }

    /**
     * Notifies whoever had the loan that nobody wants it back any more.
     *
     * @param  LoanRequestCancelled  $event
     * @return Generator<mixed, HeldLine>
     */
    #[ForActor('holderId')]
    public function onLoanRequestCancelled(LoanRequestCancelled $event): Generator
    {
        if ($event->holderId->select($this->actorId)->isDefined()) {
            $record = RecordReference::to(Loan::class, $event->loanId);
            $text = __('test_library_loans.prompts.request_cancelled', ['id' => $event->loanId]);

            yield new HeldLine($record->toText(), $text);
        }
    }

    // ----------[ Internals ]----------

    /**
     * Notes the loans of the agent whose work did not start yet.
     *
     * @return Generator<mixed, BeginLoanStartCommand>
     */
    private function beginLoans(): Generator
    {
        $untouched = Loan::query()->heldByAnyOf([$this->actorId])->unreturned()->unworked();

        if ($untouched->exists()) {
            yield new BeginLoanStartCommand($this->actorId);
        }
    }
}
