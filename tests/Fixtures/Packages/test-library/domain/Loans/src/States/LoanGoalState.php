<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\States;

use Acme\TestLibrary\Loans\Events\LoanRequestCancelled;
use Acme\TestLibrary\Loans\Events\LoanReturned;
use Acme\TestLibrary\Loans\Models\Loan;
use Acme\TestLibrary\Loans\Support\LoanGoalSource;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Engine\States\Attributes\ForActor;
use App\Engine\States\Attributes\State;
use Domain\Core\Agents\AgentActorType;
use Domain\Core\Agents\States\GoalState;
use Override;

/**
 * Has an agent go on with its loans before it stops.
 */
#[State(AgentActorType::class, 'test-library-loans.return', uniqueBy: new Some([]))]
final class LoanGoalState extends GoalState
{

    // ----------[ Events ]----------

    /**
     * Forgets a returned loan.
     *
     * @param  LoanReturned  $event
     * @return list<never>
     */
    #[ForActor('actorId')]
    public function onLoanReturned(LoanReturned $event): array
    {
        if ($event->actorId === $this->actorId) {
            $this->forgetGoal(RecordReference::to(Loan::class, $event->loanId));
        }

        return [];
    }

    /**
     * Forgets a loan nobody wants back any more.
     *
     * @param  LoanRequestCancelled  $event
     * @return list<never>
     */
    #[ForActor('holderId')]
    public function onLoanRequestCancelled(LoanRequestCancelled $event): array
    {
        if ($event->holderId->select($this->actorId)->isDefined()) {
            $this->forgetGoal(RecordReference::to(Loan::class, $event->loanId));
        }

        return [];
    }

    // ----------[ Internals ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function itemSource(): string
    {
        return LoanGoalSource::class;
    }
}
