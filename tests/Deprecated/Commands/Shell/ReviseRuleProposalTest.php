<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Shell;

use App\Deprecated\Projects\Dtos\ProjectSelection;
use App\Deprecated\Shell\Commands\OpenShellRequest\OpenShellRequestCommand;
use App\Deprecated\Shell\Commands\ProposeShellRule\ProposeShellRuleCommand;
use App\Deprecated\Shell\Commands\ReviseRuleProposal\ReviseRuleProposalCommand;
use App\Deprecated\Shell\Data\ProposalReceipt;
use App\Deprecated\Shell\Dtos\ProposedRule;
use App\Deprecated\Shell\Enums\RequestPauseReason;
use App\Deprecated\Shell\Enums\RequestStatus;
use App\Deprecated\Shell\Exceptions\RuleProposalRefused;
use App\Deprecated\Shell\Models\RuleProposal;
use App\Deprecated\Shell\Models\ShellRequest;
use Tests\Fixtures\Processes\AcmeDeclaration;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * The author revises a proposal to its second revision.
 */
#[TestsCommand(ReviseRuleProposalCommand::class)]
final class ReviseRuleProposalTest extends TestCase
{
    use RefreshHookDatabase;

    private const string FOLDER = '/projects/acme';

    public function test_the_author_revises_to_revision_two_and_a_wrong_expected_revision_is_refused(): void
    {
        $request = $this->openRequest($this->journal->localAgentId('agent-1'), RequestPauseReason::UnknownCommand);
        $receipt = $this->propose($this->journal->localAgentId('agent-1'), $request, 'request-1', AcmeDeclaration::proposedVerify());

        $this->assertThrows(
            fn () => $this->revise($this->journal->localAgentId('agent-1'), $receipt->proposalId, 0),
            RuleProposalRefused::class,
        );

        $revised = $this->revise($this->journal->localAgentId('agent-1'), $receipt->proposalId, 1);

        $this->assertSame(2, $revised->revision);
        $this->assertSame(2, RuleProposal::query()->findOrFail($receipt->proposalId)->revisions()->count());
        $this->assertSame(RequestStatus::AwaitingSampleApproval, ShellRequest::query()->findOrFail($request)->status);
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
