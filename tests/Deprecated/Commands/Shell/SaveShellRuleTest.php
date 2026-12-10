<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Shell;

use App\Deprecated\Bus\Contracts\CommandClassifier;
use App\Deprecated\Processes\Dtos\ExecutionContext;
use App\Deprecated\Processes\Enums\ShellDialect;
use App\Deprecated\Projects\Dtos\ProjectSelection;
use App\Deprecated\Records\Exceptions\RecordUnavailable;
use App\Deprecated\Shell\Commands\RefuseRuleProposal\RefuseRuleProposalCommand;
use App\Deprecated\Shell\Commands\SaveShellRule\SaveShellRuleCommand;
use App\Deprecated\Shell\Data\ApprovalReceipt;
use App\Deprecated\Shell\Data\ArgumentGrammar;
use App\Deprecated\Shell\Data\ProgramSpelling;
use App\Deprecated\Shell\Data\RuleScope;
use App\Deprecated\Shell\Data\ShellClassSet;
use App\Deprecated\Shell\Data\ShellRule;
use App\Deprecated\Shell\Enums\ProposalStatus;
use App\Deprecated\Shell\Enums\ShellClass;
use App\Deprecated\Shell\Exceptions\ApprovalRefused;
use App\Deprecated\Shell\Exceptions\ClassificationRuleRefused;
use App\Deprecated\Shell\Models\ClassificationRule;
use App\Deprecated\Shell\Models\RuleProposal;
use App\Deprecated\Support\Syntax\TreeParser;
use Tests\Fixtures\Processes\AcmeDeclaration;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\Processes\RunsAcmeRequests;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\Support\TestId;
use Tests\Deprecated\TestCase;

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
        $this->assertSame(ProposalStatus::Pending, RuleProposal::query()->sole()->status);
    }

    public function test_a_rule_of_one_project_never_classifies_a_command_of_another(): void
    {
        $this->journal->project('Shop')->idleAgent('Cy', null, 'Shop');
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
