<?php

declare(strict_types=1);

namespace Domain\Integrations\Jobs;

use App\Engine\Bus\Contracts\Job;
use App\Engine\Records\RecordReference;
use Domain\Core\Agents\Dto\RecordNotice;
use Domain\Integrations\Models\IntegrationProposal;
use Domain\Integrations\Support\OutcomeWriter;

/**
 * Writes in the chat what the user decided about a proposal, so its agent goes on with it.
 */
final readonly class WriteProposalOutcome implements Job
{
    public function __construct(public string $proposalId) {}

    /**
     * Writes the decision as the user who made it.
     */
    public function handle(OutcomeWriter $outcomes): void
    {
        foreach (IntegrationProposal::findById($this->proposalId) as $proposal) {
            $record = RecordReference::to(IntegrationProposal::class, $proposal->id);

            $text = __("integrations.proposal_message.{$proposal->currentStatus()->value}", [
                'name' => $proposal->name,
            ]);

            $notice = new RecordNotice($proposal->actor_id, $record, $text);

            $outcomes->write($proposal->inbox_id, $proposal->decider_actor_id, $notice);
        }
    }
}
