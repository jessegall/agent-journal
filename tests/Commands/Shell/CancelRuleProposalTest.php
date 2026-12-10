<?php

declare(strict_types=1);

namespace Tests\Commands\Shell;

use App\Access\Exceptions\ActorNotAllowed;
use App\Projects\Dtos\ProjectSelection;
use App\Shell\Commands\CancelRuleProposal\CancelRuleProposalCommand;
use App\Shell\Commands\OpenShellRequest\OpenShellRequestCommand;
use App\Shell\Commands\ProposeShellRule\ProposeShellRuleCommand;
use App\Shell\Commands\ReviseRuleProposal\ReviseRuleProposalCommand;
use App\Shell\Data\ProposalReceipt;
use App\Shell\Dtos\ProposedRule;
use App\Shell\Enums\ProposalStatus;
use App\Shell\Enums\RequestPauseReason;
use App\Shell\Exceptions\RuleProposalRefused;
use App\Shell\Models\RuleProposal;
use Tests\Fixtures\Processes\AcmeDeclaration;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * Only the author cancels a proposal, and a cancelled proposal takes no new revision.
 */
#[TestsCommand(CancelRuleProposalCommand::class)]
final class CancelRuleProposalTest extends TestCase
{
    use RefreshHookDatabase;

    private const string FOLDER = '/projects/acme';

    public function test_only_the_author_cancels_and_a_cancelled_proposal_takes_no_revision(): void
    {
        $request = $this->openRequest($this->journal->localAgentId('agent-1'), RequestPauseReason::UnknownCommand);
        $receipt = $this->propose($this->journal->localAgentId('agent-1'), $request, 'request-1', AcmeDeclaration::proposedVerify());

        $this->assertThrows(
            fn () => $this->journal->runAsAgentId($this->journal->localAgentId('agent-2'), new CancelRuleProposalCommand($receipt->proposalId)),
            ActorNotAllowed::class,
        );
        $this->journal->runAsAgentId($this->journal->localAgentId('agent-1'), new CancelRuleProposalCommand($receipt->proposalId));

        $this->assertSame(ProposalStatus::Cancelled, RuleProposal::query()->findOrFail($receipt->proposalId)->status);
        $this->assertThrows(
            fn () => $this->revise($this->journal->localAgentId('agent-1'), $receipt->proposalId, 1),
            RuleProposalRefused::class,
        );
    }

    private function revise(string $agentId, string $proposalId, int $expectedRevision): ProposalReceipt
    {
        $command = new ReviseRuleProposalCommand(
            $proposalId,
            expectedRevision: $expectedRevision,
            proposed: AcmeDeclaration::proposedVerify(),
        );

        return $this->journal->runAsAgentId($agentId, $command);
    }

    private function openRequest(string $agentId, RequestPauseReason $reason): string
    {
        $command = new OpenShellRequestCommand(
            operation: 'acme verify',
            bindingDigest: str_repeat('a', 64),
            line: 'acme verify',
            workingFolder: self::FOLDER,
            reason: $reason,
            projectSelectionKey: ProjectSelection::all()->key(),
        );

        return $this->journal->runAsAgentId($agentId, $command)->id;
    }

    private function propose(
        string $agentId,
        string $request,
        string $requestId,
        ProposedRule $proposed,
    ): ProposalReceipt {
        return $this->journal->runAsAgentId($agentId, new ProposeShellRuleCommand($request, $requestId, $proposed));
    }
}
