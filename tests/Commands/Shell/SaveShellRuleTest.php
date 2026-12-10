<?php

declare(strict_types=1);

namespace Tests\Commands\Shell;

use App\Bus\Contracts\CommandClassifier;
use App\Bus\Exceptions\CommandAdmissionRefused;
use App\Processes\Dtos\ExecutionContext;
use App\Processes\Enums\ShellDialect;
use App\Projects\Dtos\ProjectSelection;
use App\Records\Exceptions\RecordUnavailable;
use App\Shell\Commands\RefuseRuleProposal\RefuseRuleProposalCommand;
use App\Shell\Commands\SaveShellRule\SaveShellRuleCommand;
use App\Shell\Data\ApprovalReceipt;
use App\Shell\Data\ArgumentGrammar;
use App\Shell\Data\ProgramSpelling;
use App\Shell\Data\RuleScope;
use App\Shell\Data\ShellClassSet;
use App\Shell\Data\ShellRule;
use App\Shell\Enums\ProposalStatus;
use App\Shell\Enums\ShellClass;
use App\Shell\Exceptions\ApprovalRefused;
use App\Shell\Exceptions\ClassificationRuleRefused;
use App\Shell\Models\ClassificationRule;
use App\Shell\Models\RuleProposal;
use App\Support\Syntax\TreeParser;
use Tests\Fixtures\Processes\AcmeDeclaration;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\Processes\RunsAcmeRequests;
use Tests\Support\RefreshHookDatabase;
use Tests\Support\TestId;
use Tests\TestCase;

/**
 * A second approval on the same base fails naming the active revision, and a check saved without a request is
 * refused.
 */
#[TestsCommand(SaveShellRuleCommand::class)]
final class SaveShellRuleTest extends TestCase
{
    use RefreshHookDatabase;
    use RunsAcmeRequests;

    private const string AT_REVISION = 'is at revision 1';

    protected function setUp(): void
    {
        parent::setUp();

        $this->openAcmeRequest();
    }

    public function test_a_second_approval_on_the_same_base_fails_naming_the_active_revision(): void
    {
        $first = $this->saveOrdinary('save-1', 0);
        $this->assertSame(1, $first->revision);

        try {
            $this->saveOrdinary('save-2', 0);
            $this->fail('The second approval on the same base was accepted.');
        } catch (ClassificationRuleRefused $refusal) {
            $this->assertStringContainsString(self::AT_REVISION, $refusal->getMessage());
        }

        $this->assertSame(2, $this->saveOrdinary('save-3', 1)->revision);
    }

    public function test_saving_a_validation_without_a_request_is_refused(): void
    {
        $save = new SaveShellRuleCommand('save-1', AcmeDeclaration::proposedVerify(), 0, 'trusted', projectSelectionKey: ProjectSelection::all()->key());

        $this->assertThrows(
            fn () => $this->journal->actAsUserId(TestId::of(7))->runUnkeyed($save),
            ApprovalRefused::class,
        );
        $this->assertThrows(
            fn () => $this->journal->actAsUserId(TestId::of(7))->runUnkeyed(
                new RefuseRuleProposalCommand('no-such-proposal', 'none'),
            ),
            RecordUnavailable::class,
        );
        $this->assertThrows(
            fn () => $this->journal->runAsStart(
                $this->start,
                new RefuseRuleProposalCommand($this->proposalId(), 'agents cannot'),
            ),
            CommandAdmissionRefused::class,
        );
        $this->assertSame(ProposalStatus::Pending, RuleProposal::query()->sole()->status);
    }

    public function test_a_rule_of_one_project_never_classifies_a_command_of_another(): void
    {
        $this->journal->project('Shop')->idleAgent('Cy', 'agent', 'Shop');
        $this->journal->actAsUserId(TestId::of(7))->runUnkeyed(
            new SaveShellRuleCommand('save-1', AcmeDeclaration::proposed($this->tidyRule()), 0, 'reviewed', projectSelectionKey: ProjectSelection::all()->key()),
        );
        $this->assertSame(1, ClassificationRule::query()->count());

        $this->assertTrue($this->isKnownTo($this->start->agent->id, 'tidy list'));
        $this->assertFalse($this->isKnownTo($this->journal->agentCalled('Cy')->id, 'tidy list'));
        $this->assertTrue($this->isKnownTo($this->start->agent->id, 'tidy list'));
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

    /**
     * Whether the line is known to the agent, classified under the agent's own project.
     */
    private function isKnownTo(string $agentId, string $line): bool
    {
        $this->app->forgetScopedInstances();
        $this->journal->actAsAgentIds($agentId, $this->start->session->id);
        $tree = $this->app->make(TreeParser::class)->parse($line, ShellDialect::Bash);

        $classifier = $this->app->make(CommandClassifier::class);

        return $classifier->classify($tree, ExecutionContext::inFolder(base_path()))->isKnown();
    }
}
