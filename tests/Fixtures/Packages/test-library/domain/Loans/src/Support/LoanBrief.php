<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Loans\Support;

use Acme\TestLibrary\Loans\Commands\StartForLoan\StartForLoanCommand;
use Acme\TestLibrary\Loans\Models\Loan;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\AssignmentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Data\StartedConversationData;
use Domain\Core\Agents\Dto\BriefOrigin;
use Domain\Core\Inboxes\Contracts\InboxesApi;

/**
 * The brief an agent gives the agent it starts for a loan.
 */
final readonly class LoanBrief
{
    public function __construct(private AgentsApi $agents, private InboxesApi $inboxes) {}

    /**
     * Sends the brief about the loan to the started agent.
     */
    public function send(
        AgentContract $giver,
        StartedConversationData $started,
        Loan $loan,
        StartForLoanCommand $command,
    ): void {
        $child = $this->agents->findFirst(AgentFilters::forActors($started->agentActorId))->get();
        $work = __('test_library_loans.goal.brief', [
            'title' => $loan->title,
            'id' => $loan->id,
        ]);

        $this->agents->assign(
            $giver->id,
            $child->id,
            $started->inbox->id,
            $work,
            RecordReference::to(Loan::class, $loan->id)->toText(),
            self::digestOf($command->requestKey),
            hash('sha256', $work),
            $command->choice->driver->key(),
            $command->choice->model,
            $command->choice->effort,
            'shared',
            origin: new Some(new BriefOrigin(RecordReference::to(Loan::class, $loan->id), $loan->holder_revision)),
        );
    }

    /**
     * Files the loan as the report on the brief the agent was given about it, when there was one.
     */
    public function complete(Loan $loan, string $actorId): void
    {
        $record = RecordReference::to(Loan::class, $loan->id);
        $filters = AssignmentFilters::handedTo($actorId)->about($record, $loan->holder_revision);

        foreach ($this->agents->findAssignments($filters)->keys() as $briefId) {
            $this->agents->completeBrief(
                (string) $briefId,
                $record,
                $loan->holder_revision,
            );
        }
    }

    /**
     * Deletes the brief the loan's agent was sent for its start, when there was one.
     */
    public function withdraw(Loan $loan): void
    {
        foreach ($loan->start_request_key as $key) {
            foreach ($loan->requester_actor_id as $giverActorId) {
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
        return hash('sha256', "test_library_loan:{$requestKey}");
    }
}
