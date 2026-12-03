<?php

declare(strict_types=1);

namespace Tests\Commands\CommandRules;

use App\Shell\Commands\ApproveRuleProposal\ApproveRuleProposalCommand;
use App\Shell\Commands\RestoreCommandRule\RestoreCommandRuleCommand;
use App\Shell\Commands\RetireCommandRule\RetireCommandRuleCommand;
use App\Shell\Commands\SaveCommandRule\SaveCommandRuleCommand;
use App\Shell\Data\ApprovalReceipt;
use App\Shell\Data\ArgumentGrammar;
use App\Shell\Data\CommandClassSet;
use App\Shell\Data\CommandRule;
use App\Shell\Data\OwnerApproval;
use App\Shell\Data\ProgramSpellings;
use App\Shell\Data\RuleScope;
use App\Shell\Enums\ClassificationStatus;
use App\Shell\Enums\CommandClass;
use App\Shell\Enums\ProposalStatus;
use App\Shell\Models\ClassificationRule;
use App\Shell\Models\RuleProposal;
use Tests\Fixtures\Processes\AcmeDeclarations;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\Processes\RunsAcmeRequests;
use Tests\Support\RefreshHookDatabase;
use Tests\Support\TestIds;
use Tests\TestCase;

/**
 * A retired rule restored needs a new approval before it is active again.
 */
#[TestsCommand(RestoreCommandRuleCommand::class)]
final class RestoreCommandRuleTest extends TestCase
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

        $this->journal->actAsUserId(TestIds::of(7))->runUnkeyed(new RetireCommandRuleCommand($rule->id, 1, 'replaced by a script'));
        $this->assertSame(ClassificationStatus::Retired, $rule->refresh()->status);

        $restored = $this->journal->actAsUserId(TestIds::of(7))->runUnkeyed(new RestoreCommandRuleCommand($rule->id, 1, 1, 'restore-1'));
        $this->assertSame(ProposalStatus::Pending, $restored->status);
        $this->assertSame(ClassificationStatus::Retired, $rule->refresh()->status);

        $this->journal->actAsUserId(TestIds::of(7))->runUnkeyed(new ApproveRuleProposalCommand($restored->proposalId, new OwnerApproval(1, 1, [], 'back again')));
        $this->assertSame(ClassificationStatus::Active, $rule->refresh()->status);
        $this->assertSame(2, $rule->active_revision);
    }

    private function saveOrdinary(string $requestId, int $expectedActive): ApprovalReceipt
    {
        $rule = CommandRule::forProgram(
            'project.tidy.list',
            new ProgramSpellings('tidy'),
            ['list'],
            ArgumentGrammar::none(),
            CommandClassSet::of(CommandClass::Read),
        )->ownedBy(RuleScope::project(), 1);
        $proposed = AcmeDeclarations::proposed($rule);

        $save = new SaveCommandRuleCommand($requestId, $proposed, $expectedActive, 'reviewed');

        return $this->journal->actAsUserId(TestIds::of(7))->runUnkeyed($save);
    }

    private function proposalId(): string
    {
        return RuleProposal::query()->where('command_request_id', $this->requestId)->sole()->id;
    }
}
