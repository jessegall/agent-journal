<?php

declare(strict_types=1);

namespace Tests\Commands\Shell;

use App\Bus\Exceptions\CommandAdmissionRefused;
use App\Projects\CurrentProject;
use App\Projects\Dtos\ProjectSelection;
use App\Records\Exceptions\RecordUnavailable;
use App\Shell\Commands\ApproveRuleProposal\ApproveRuleProposalCommand;
use App\Shell\Commands\ProveReader\ProveReaderCommand;
use App\Shell\Commands\SaveShellRule\SaveShellRuleCommand;
use App\Shell\Data\ArgumentGrammar;
use App\Shell\Data\ProgramSpelling;
use App\Shell\Data\ReaderApproval;
use App\Shell\Data\RuleScope;
use App\Shell\Data\ShellClassSet;
use App\Shell\Data\ShellRule;
use App\Shell\Dtos\OwnerApproval;
use App\Shell\Enums\ClassificationStatus;
use App\Shell\Enums\ProposalStatus;
use App\Shell\Enums\RequestStatus;
use App\Shell\Enums\ShellClass;
use App\Shell\Events\RuleActivated;
use App\Shell\Exceptions\ApprovalRefused;
use App\Shell\Exceptions\RuleProposalRefused;
use App\Shell\Models\ClassificationRule;
use App\Shell\Models\RuleProposal;
use App\Shell\Models\RuleRevision;
use Illuminate\Support\Facades\Event;
use Tests\Fixtures\Processes\AcmeDeclaration;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\Processes\RunsAcmeRequests;
use Tests\Support\RefreshHookDatabase;
use Tests\Support\TestId;
use Tests\TestCase;

/**
 * The owner approves a proven pair of declaration and reader and the rule is active; an agent cannot approve, and an
 * approval without a proof or with another reader's proof is refused.
 */
#[TestsCommand(ApproveRuleProposalCommand::class)]
final class ApproveRuleProposalTest extends TestCase
{
    use RefreshHookDatabase;
    use RunsAcmeRequests;

    protected function setUp(): void
    {
        parent::setUp();

        $this->openAcmeRequest();
    }

    public function test_the_owner_approves_the_proven_pair_and_the_rule_is_active(): void
    {
        Event::fake([RuleActivated::class]);
        [$reader, $proof] = $this->provenReader();

        $receipt = $this->journal->actAsUserId(TestId::of(7))->runUnkeyed(
            new ApproveRuleProposalCommand($this->proposalId(), $this->approval($reader, $proof, 0)),
        )->get();

        $this->assertSame('project.acme.verify', $receipt->ruleId);
        $this->assertSame(1, $receipt->revision);
        $rule = ClassificationRule::query()->sole();
        $this->assertSame(ClassificationStatus::Active, $rule->status);
        $revision = RuleRevision::query()->findOrFail($rule->active_revision_id);
        $this->assertSame([new ReaderApproval($reader, $proof)->toArray()], $revision->reader_approvals->toArray());
        $this->assertSame(RequestStatus::Active, $this->request()->status);
        $this->assertSame(ProposalStatus::Approved, RuleProposal::query()->sole()->status);
        Event::assertDispatched(RuleActivated::class);
    }

    public function test_an_approval_of_a_revision_that_is_not_current_is_refused(): void
    {
        [$reader, $proof] = $this->provenReader();
        $stale = new OwnerApproval(2, 0, [new ReaderApproval($reader, $proof)], 'proven on real samples');

        $this->assertThrows(
            fn () => $this->journal->actAsUserId(TestId::of(7))->runUnkeyed(
                new ApproveRuleProposalCommand($this->proposalId(), $stale),
            ),
            RuleProposalRefused::class,
        );
        $this->assertSame(0, ClassificationRule::query()->count());
    }

    public function test_an_agent_cannot_approve(): void
    {
        [$reader, $proof] = $this->provenReader();

        $approve = new ApproveRuleProposalCommand($this->proposalId(), $this->approval($reader, $proof, 0));

        $this->assertThrows(
            fn () => $this->journal->runAsStart($this->start, $approve),
            CommandAdmissionRefused::class,
        );
        $this->assertSame(0, ClassificationRule::query()->count());
    }

    public function test_approval_without_a_proof_or_with_another_readers_proof_is_refused(): void
    {
        [$reader, $proof] = $this->provenReader();
        $other = $this->reader();
        $without = new ApproveRuleProposalCommand($this->proposalId(), new OwnerApproval(1, 0, [], 'looks right'));
        $mismatched = new ApproveRuleProposalCommand($this->proposalId(), $this->approval($other, $proof, 0));

        $this->assertThrows(
            fn () => $this->journal->actAsUserId(TestId::of(7))->runUnkeyed($without),
            ApprovalRefused::class,
        );
        $this->assertThrows(
            fn () => $this->journal->actAsUserId(TestId::of(7))->runUnkeyed($mismatched),
            ApprovalRefused::class,
        );
        $this->assertSame(0, ClassificationRule::query()->count());
    }

    public function test_another_projects_proposal_is_not_found_under_a_selection_of_one_project(): void
    {
        $this->journal->project('Shop');
        $this->journal->actAsUserId(TestId::of(7))->runUnkeyed(
            new SaveShellRuleCommand('save-1', AcmeDeclaration::proposed($this->tidyRule()), 0, 'reviewed', projectSelectionKey: ProjectSelection::all()->key()),
        );
        $proposal = RuleProposal::query()->latest('id')->firstOrFail();
        $shop = ProjectSelection::of($this->journal->projectCalled('Shop')->id);

        $this->assertThrows(
            fn () => $this->app->make(CurrentProject::class)->within($shop, fn () => $this->journal->runUnkeyed(
                new ApproveRuleProposalCommand($proposal->id, new OwnerApproval(1, 0, [], 'b')),
            )),
            RecordUnavailable::class,
        );
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function provenReader(): array
    {
        $passed = $this->sample(0, self::PASSED_OUTPUT, isRead: true);
        $results = $this->sample(1, self::RESULTS_OUTPUT, isRead: true);
        $reader = $this->reader();

        return [
            $reader,
            $this->journal->runAsStart(
                $this->start,
                new ProveReaderCommand($this->requestId, $reader, [$passed, $results]),
            )->get()->id,
        ];
    }

    private function approval(string $reader, string $proof, int $expectedActive): OwnerApproval
    {
        return new OwnerApproval(1, $expectedActive, [new ReaderApproval($reader, $proof)], 'proven on real samples');
    }

    private function proposalId(): string
    {
        return RuleProposal::query()->where('shell_request_id', $this->requestId)->sole()->id;
    }

    private function tidyRule(): ShellRule
    {
        return ShellRule::forProgram(
            'project.tidy.list',
            new ProgramSpelling('tidy'),
            ['list'],
            ArgumentGrammar::none(),
            ShellClassSet::of(ShellClass::Read),
        )->ownedBy(RuleScope::project(), 1);
    }
}
