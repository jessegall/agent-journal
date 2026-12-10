<?php

declare(strict_types=1);

namespace Tests\Commands\Shell;

use App\Access\Exceptions\ActorNotAllowed;
use App\Projects\Dtos\ProjectSelection;
use App\Shell\Commands\OpenShellRequest\OpenShellRequestCommand;
use App\Shell\Commands\ProposeShellRule\ProposeShellRuleCommand;
use App\Shell\Data\ArgumentGrammar;
use App\Shell\Data\ProgramSpelling;
use App\Shell\Data\ProposalReceipt;
use App\Shell\Data\RuleScope;
use App\Shell\Data\ShellClassSet;
use App\Shell\Data\ShellRule;
use App\Shell\Dtos\ProposedRule;
use App\Shell\Enums\ProposalStatus;
use App\Shell\Enums\RequestPauseReason;
use App\Shell\Enums\RequestStatus;
use App\Shell\Enums\ShellClass;
use App\Shell\Enums\ShellType;
use App\Shell\Enums\ToolType;
use App\Shell\Exceptions\RuleProposalRefused;
use App\Shell\Models\ClassificationRule;
use App\Shell\Models\RuleProposal;
use App\Shell\Models\RuleRevision;
use App\Shell\Models\ShellRequest;
use App\Shell\ShellRuleRegistry;
use Tests\Fixtures\Processes\AcmeDeclaration;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * An agent proposes a command rule: a complete proposal waits for review and moves the request on without activating;
 * one without its exit policy stays a draft naming the field, a check cannot be relabelled as ordinary, and the same
 * request id makes no duplicate while another payload under it is refused; an agent other than the requester is refused.
 */
#[TestsCommand(ProposeShellRuleCommand::class)]
final class ProposeShellRuleTest extends TestCase
{
    use RefreshHookDatabase;

    private const string FOLDER = '/projects/acme';

    public function test_a_complete_proposal_waits_for_review_and_moves_the_request_on_without_activating(): void
    {
        $request = $this->openRequest($this->journal->localAgentId('agent-1'), RequestPauseReason::UnknownCommand);

        $receipt = $this->propose($this->journal->localAgentId('agent-1'), $request, 'request-1', AcmeDeclaration::proposedVerify());

        $this->assertSame(ProposalStatus::Pending, $receipt->status);
        $this->assertSame([], $receipt->missingFields);
        $this->assertSame(RequestStatus::AwaitingSampleApproval, ShellRequest::query()->findOrFail($request)->status);
        $this->assertSame(0, ClassificationRule::query()->count());
        $this->assertSame(0, RuleRevision::query()->count());
    }

    public function test_a_proposal_without_its_exit_policy_stays_a_draft_naming_the_field(): void
    {
        $request = $this->openRequest($this->journal->localAgentId('agent-1'), RequestPauseReason::UnknownCommand);
        $unproven = ShellRule::forInspection(
            'project.acme.verify',
            new ProgramSpelling('acme'),
            ['verify'],
            ArgumentGrammar::none(),
            ShellClassSet::of(ShellClass::Read),
            ShellType::Verification,
            ToolType::Other,
        )->ownedBy(RuleScope::project(), 1);

        $receipt = $this->propose($this->journal->localAgentId('agent-1'), $request, 'request-1', AcmeDeclaration::proposed($unproven));

        $this->assertSame(ProposalStatus::Draft, $receipt->status);
        $this->assertSame(['contracts.0.exits'], $receipt->missingFields);
        $this->assertSame(RequestStatus::CollectingDeclaration, ShellRequest::query()->findOrFail($request)->status);
    }

    public function test_a_command_known_as_a_validation_cannot_be_relabelled_as_ordinary(): void
    {
        $ordinary = AcmeDeclaration::proposed($this->ordinary());
        $readerRequest = $this->openRequest($this->journal->localAgentId('agent-1'), RequestPauseReason::ReaderRequired);
        $this->assertThrows(
            fn () => $this->propose($this->journal->localAgentId('agent-1'), $readerRequest, 'request-1', $ordinary),
            RuleProposalRefused::class,
        );

        $this->app->instance(ShellRuleRegistry::class, ShellRuleRegistry::from([AcmeDeclaration::verify()]));
        $unknownRequest = $this->openRequest($this->journal->localAgentId('agent-2'), RequestPauseReason::UnknownCommand);
        $this->assertThrows(
            fn () => $this->propose($this->journal->localAgentId('agent-2'), $unknownRequest, 'request-2', $ordinary),
            RuleProposalRefused::class,
        );
        $this->assertSame(0, RuleProposal::query()->count());
    }

    public function test_the_same_request_id_makes_no_duplicate_and_another_payload_is_refused(): void
    {
        $request = $this->openRequest($this->journal->localAgentId('agent-1'), RequestPauseReason::UnknownCommand);

        $first = $this->propose($this->journal->localAgentId('agent-1'), $request, 'request-1', AcmeDeclaration::proposedVerify());
        $again = $this->propose($this->journal->localAgentId('agent-1'), $request, 'request-1', AcmeDeclaration::proposedVerify());

        $this->assertSame($first->proposalId, $again->proposalId);
        $this->assertSame(1, RuleProposal::query()->count());
        $other = new ProposedRule(AcmeDeclaration::verify(), '', []);
        $this->assertThrows(
            fn () => $this->propose($this->journal->localAgentId('agent-1'), $request, 'request-1', $other),
            RuleProposalRefused::class,
        );
    }

    public function test_an_agent_other_than_the_requester_is_refused(): void
    {
        $request = $this->openRequest($this->journal->localAgentId('agent-1'), RequestPauseReason::UnknownCommand);

        $this->assertThrows(
            fn () => $this->propose($this->journal->localAgentId('agent-2'), $request, 'request-1', AcmeDeclaration::proposedVerify()),
            ActorNotAllowed::class,
        );
    }

    private function ordinary(): ShellRule
    {
        return ShellRule::forProgram(
            'project.acme.verify',
            new ProgramSpelling('acme'),
            ['verify'],
            ArgumentGrammar::none(),
            ShellClassSet::of(ShellClass::Read),
        )->ownedBy(RuleScope::project(), 1);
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
