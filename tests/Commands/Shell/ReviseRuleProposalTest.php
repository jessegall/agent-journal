<?php

declare(strict_types=1);

namespace Tests\Commands\Shell;

use App\Access\Exceptions\ActorNotAllowed;
use App\Projects\Dtos\ProjectSelection;
use App\Shell\Commands\OpenShellRequest\OpenShellRequestCommand;
use App\Shell\Commands\ProposeShellRule\ProposeShellRuleCommand;
use App\Shell\Commands\ReviseRuleProposal\ReviseRuleProposalCommand;
use App\Shell\Data\ProposalReceipt;
use App\Shell\Dtos\ProposedRule;
use App\Shell\Enums\RequestPauseReason;
use App\Shell\Enums\RequestStatus;
use App\Shell\Exceptions\RuleProposalRefused;
use App\Shell\Models\RuleProposal;
use App\Shell\Models\ShellRequest;
use Tests\Fixtures\Processes\AcmeDeclaration;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * The author revises a proposal to its second revision; another agent cannot.
 */
#[TestsCommand(ReviseRuleProposalCommand::class)]
final class ReviseRuleProposalTest extends TestCase
{
    use RefreshHookDatabase;

    private const string FOLDER = '/projects/acme';

    public function test_the_author_revises_to_revision_two_and_another_agent_cannot(): void
    {
        $request = $this->openRequest($this->journal->localAgentId('agent-1'), RequestPauseReason::UnknownCommand);
        $receipt = $this->propose($this->journal->localAgentId('agent-1'), $request, 'request-1', AcmeDeclaration::proposedVerify());

        $this->assertThrows(
            fn () => $this->revise($this->journal->localAgentId('agent-2'), $receipt->proposalId, 1),
            ActorNotAllowed::class,
        );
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
