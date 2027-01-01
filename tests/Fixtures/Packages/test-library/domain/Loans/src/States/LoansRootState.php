<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\States;

use Acme\TestLibrary\Loans\Commands\BeginLoanStart\BeginLoanStartCommand;
use Acme\TestLibrary\Loans\Events\LoanGiven;
use Acme\TestLibrary\Loans\Events\LoanLeftOpen;
use Acme\TestLibrary\Loans\Events\LoanWithdrawn;
use Acme\TestLibrary\Loans\Models\Loan;
use Acme\TestLibrary\Loans\Support\LoanGoals;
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
    ) {}

    // ----------[ Hooks ]----------

    /**
     * Starts the loan goal state when the agent stops with a loan of its own.
     *
     * @return Generator<mixed, StartWithHook>
     */
    #[Hook(HookType::StopRequested)]
    public function onStopRequested(HookCall $call): Generator
    {
        if ($this->frames->holdersOf(LoanGoalState::class, [$this->actorId]) !== []) {
            return;
        }

        if (Loan::query()->heldByAnyOf([$this->actorId])->unreturned()->exists()) {
            yield new StartWithHook($this->states->build(LoanGoalState::class, [], $this->actorId));
        }
    }

    /**
     * Notes that an agent that was started for a loan had its first turn.
     *
     * @return Generator<mixed, BeginLoanStartCommand>
     */
    #[Hook(HookType::PromptSubmitted)]
    public function onPromptSubmitted(): Generator
    {
        if (Loan::query()->heldByAnyOf([$this->actorId])->starting()->exists()) {
            yield new BeginLoanStartCommand($this->actorId);
        }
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

                yield WakeLine::about($record, LoanGoals::instructionFor($loan));
            }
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

            yield WakeLine::about($record, LoanGoals::instructionFor($loan));
        }
    }

    /**
     * Notifies whoever had the loan that nobody wants it back any more.
     *
     * @param  LoanWithdrawn  $event
     * @return Generator<mixed, HeldLine>
     */
    #[ForActor('holderId')]
    public function onLoanWithdrawn(LoanWithdrawn $event): Generator
    {
        if ($event->holderId->select($this->actorId)->isDefined()) {
            $record = RecordReference::to(Loan::class, $event->loanId);
            $line = __('test_library_loans.prompts.withdrawn', ['id' => $event->loanId]);

            yield new HeldLine($record->toText(), $line);
        }
    }
}
