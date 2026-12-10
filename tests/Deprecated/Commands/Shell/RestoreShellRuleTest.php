<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Shell;

use App\Projects\Dtos\ProjectSelection;
use App\Shell\Commands\ApproveRuleProposal\ApproveRuleProposalCommand;
use App\Shell\Commands\RestoreShellRule\RestoreShellRuleCommand;
use App\Shell\Commands\RetireShellRule\RetireShellRuleCommand;
use App\Shell\Commands\SaveShellRule\SaveShellRuleCommand;
use App\Shell\Data\ApprovalReceipt;
use App\Shell\Data\ArgumentGrammar;
use App\Shell\Data\ProgramSpelling;
use App\Shell\Data\RuleScope;
use App\Shell\Data\ShellClassSet;
use App\Shell\Data\ShellRule;
use App\Shell\Dtos\OwnerApproval;
use App\Shell\Enums\ClassificationStatus;
use App\Shell\Enums\ProposalStatus;
use App\Shell\Enums\ShellClass;
use App\Shell\Models\ClassificationRule;
use App\Shell\Models\RuleProposal;
use Tests\Fixtures\Processes\AcmeDeclaration;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\Processes\RunsAcmeRequests;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\Support\TestId;
use Tests\Deprecated\TestCase;

/**
 * A retired rule restored needs a new approval before it is active again.
 */
#[TestsCommand(RestoreShellRuleCommand::class)]
final class RestoreShellRuleTest extends TestCase
{
    use RefreshHookDatabase;
    use RunsAcmeRequests;

    protected function setUp(): void
    {
        parent::setUp();

        $this->openAcmeRequest();
    }

    public function test_retire_then_restore_needs_a_new_approval(): void
    {
        $this->saveOrdinary('save-1', 0);
        $rule = ClassificationRule::query()->sole();

        $this->journal->actAsUserId(TestId::of(7))->runUnkeyed(
            new RetireShellRuleCommand($rule->id, 1, 'replaced by a script'),
        );
        $this->assertSame(ClassificationStatus::Retired, $rule->refresh()->status);

        $restored = $this->journal->actAsUserId(TestId::of(7))->runUnkeyed(
            new RestoreShellRuleCommand($rule->id, fromRevision: 1, expectedRevision: 1, requestId: 'restore-1'),
        )->get();
        $this->assertSame(ProposalStatus::Pending, $restored->status);
        $this->assertSame(ClassificationStatus::Retired, $rule->refresh()->status);

        $this->journal->actAsUserId(TestId::of(7))->runUnkeyed(
            new ApproveRuleProposalCommand($restored->proposalId, new OwnerApproval(1, 1, [], 'back again')),
        );
        $this->assertSame(ClassificationStatus::Active, $rule->refresh()->status);
        $this->assertSame(2, $rule->active_revision);
    }

    private function saveOrdinary(string $requestId, int $expectedActive): ApprovalReceipt
    {
        $rule = ShellRule::forProgram(
            'project.tidy.list',
            new ProgramSpelling('tidy'),
            ['list'],
            ArgumentGrammar::none(),
            ShellClassSet::of(ShellClass::Read),
        )->ownedBy(RuleScope::project(), 1);
        $proposed = AcmeDeclaration::proposed($rule);

        $save = new SaveShellRuleCommand($requestId, $proposed, $expectedActive, 'reviewed', projectSelectionKey: ProjectSelection::all()->key());

        return $this->journal->actAsUserId(TestId::of(7))->runUnkeyed($save)->get();
    }

    private function proposalId(): string
    {
        return RuleProposal::query()->where('shell_request_id', $this->requestId)->sole()->id;
    }
}
