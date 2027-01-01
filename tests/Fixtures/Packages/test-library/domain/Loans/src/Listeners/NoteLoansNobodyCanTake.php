<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Listeners;

use Acme\TestLibrary\Loans\Models\Loan;
use Acme\TestLibrary\Loans\Support\LoanGoalSource;
use App\Engine\Domains\QueryLimit;
use App\Engine\Records\RecordReference;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Events\AgentDeleted;
use Domain\Core\Agents\Events\AgentDismissed;
use Domain\Core\Agents\Events\AgentUpdated;

/**
 * Has the journal look at the free loans once no agent is left to take them, so it says so.
 */
final readonly class NoteLoansNobodyCanTake
{
    public function __construct(private LoanGoalSource $goals, private AgentsApi $agents) {}

    /**
     * Looks only when no agent qualifies any more.
     */
    public function handle(AgentDeleted|AgentDismissed|AgentUpdated $changed): void
    {
        if ($this->goals->hasQualifiedAgent()) {
            return;
        }

        $unnoted = Loan::query()->free()->unreturned()->unnoted()
            ->limit(QueryLimit::RECORD_LIMIT)
            ->get();

        foreach ($unnoted as $loan) {
            $this->agents->freeGoalsChanged(RecordReference::to(Loan::class, $loan->id));
        }
    }
}
