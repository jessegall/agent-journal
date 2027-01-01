<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Support;

use Acme\TestLibrary\Loans\Commands\StartForLoan\StartForLoanCommand;
use Acme\TestLibrary\Loans\Models\Loan;
use Acme\TestLibrary\Loans\Resources\LoanResource;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\AssignmentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Data\StartedConversationData;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Illuminate\Container\Attributes\Scoped;

/**
 * The brief an agent gives the agent it starts for a loan.
 */
#[Scoped]
final readonly class LoanBrief
{
    public function __construct(private AgentsApi $agents, private InboxesApi $inboxes) {}

    /**
     * Sends the brief about the loan to the started agent.
     */
    public function send(
        AgentContract $giver,
        StartedConversationData $started,
        LoanResource $loan,
        StartForLoanCommand $command,
    ): void {
        $child = $this->agents->findFirst(AgentFilters::forActors($started->agentActorId))->get();

        $work = __('test_library_loans.goal.brief', [
            'title' => $loan->title,
            'id' => $loan->id,
        ]);

        $record = RecordReference::to(Loan::class, $loan->id);

        $this->agents->assign(
            $giver->id,
            $child->id,
            $started->inbox->id,
            $work,
            $record->toText(),
            self::digestOf($command->requestKey),
            hash('sha256', $work),
            $command->choice->driver->key(),
            $command->choice->model,
            $command->choice->effort,
            'shared',
            about: new Some($record),
            aboutRevision: new Some($loan->holderRevision),
        );
    }

    /**
     * Files the loan as the report on the brief the agent was given about it, when there was one.
     */
    public function complete(LoanResource $loan, string $actorId): void
    {
        $record = RecordReference::to(Loan::class, $loan->id);
        $filters = AssignmentFilters::handedTo($actorId)->about($record, $loan->holderRevision);

        foreach ($this->agents->findAssignments($filters)->keys() as $briefId) {
            $this->agents->completeBrief(
                (string) $briefId,
                $record,
                $loan->holderRevision,
            );
        }
    }

    /**
     * Deletes the brief the loan's agent was sent for its start, when there was one.
     */
    public function delete(LoanResource $loan): void
    {
        foreach ($loan->startRequestKey as $key) {
            foreach ($loan->requesterActorId as $giverActorId) {
                $filters = AssignmentFilters::ofRequest($giverActorId, self::digestOf($key));

                foreach ($this->agents->findAssignments($filters) as $assignment) {
                    $this->inboxes->deleteMessage($assignment->inboxId, $assignment->messageId);
                }
            }
        }
    }

    /**
     * What recognises the assignment of a start request.
     */
    private static function digestOf(string $requestKey): string
    {
        return hash('sha256', "loan_start:{$requestKey}");
    }
}
