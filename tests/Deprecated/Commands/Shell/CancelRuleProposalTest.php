<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Shell;

use App\Deprecated\Projects\Dtos\ProjectSelection;
use App\Deprecated\Shell\Commands\CancelRuleProposal\CancelRuleProposalCommand;
use App\Deprecated\Shell\Commands\OpenShellRequest\OpenShellRequestCommand;
use App\Deprecated\Shell\Commands\ProposeShellRule\ProposeShellRuleCommand;
use App\Deprecated\Shell\Commands\ReviseRuleProposal\ReviseRuleProposalCommand;
use App\Deprecated\Shell\Data\ProposalReceipt;
use App\Deprecated\Shell\Dtos\ProposedRule;
use App\Deprecated\Shell\Enums\ProposalStatus;
use App\Deprecated\Shell\Enums\RequestPauseReason;
use App\Deprecated\Shell\Exceptions\RuleProposalRefused;
use App\Deprecated\Shell\Models\RuleProposal;
use Tests\Fixtures\Processes\AcmeDeclaration;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * The author cancels a proposal, and a cancelled proposal takes no new revision.
 */
#[TestsCommand(CancelRuleProposalCommand::class)]
final class CancelRuleProposalTest extends TestCase
{
    use RefreshHookDatabase;

    private const string FOLDER = '/projects/acme';

    public function test_the_author_cancels_and_a_cancelled_proposal_takes_no_revision(): void
    {
        $request = $this->openRequest($this->journal->localAgentId('agent-1'), RequestPauseReason::UnknownCommand);
        $receipt = $this->propose($this->journal->localAgentId('agent-1'), $request, 'request-1', AcmeDeclaration::proposedVerify());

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
