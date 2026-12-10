<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Shell;

use App\Deprecated\Projects\Dtos\ProjectSelection;
use App\Deprecated\Shell\Commands\ApproveRuleProposal\ApproveRuleProposalCommand;
use App\Deprecated\Shell\Commands\RestoreShellRule\RestoreShellRuleCommand;
use App\Deprecated\Shell\Commands\RetireShellRule\RetireShellRuleCommand;
use App\Deprecated\Shell\Commands\SaveShellRule\SaveShellRuleCommand;
use App\Deprecated\Shell\Data\ApprovalReceipt;
use App\Deprecated\Shell\Data\ArgumentGrammar;
use App\Deprecated\Shell\Data\ProgramSpelling;
use App\Deprecated\Shell\Data\RuleScope;
use App\Deprecated\Shell\Data\ShellClassSet;
use App\Deprecated\Shell\Data\ShellRule;
use App\Deprecated\Shell\Dtos\OwnerApproval;
use App\Deprecated\Shell\Enums\ClassificationStatus;
use App\Deprecated\Shell\Enums\ProposalStatus;
use App\Deprecated\Shell\Enums\ShellClass;
use App\Deprecated\Shell\Models\ClassificationRule;
use App\Deprecated\Shell\Models\RuleProposal;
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
