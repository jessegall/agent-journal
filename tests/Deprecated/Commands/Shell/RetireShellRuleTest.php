<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Shell;

use App\Actors\ActorReference;
use App\Agents\Models\Agent;
use App\Processes\Models\ProcessRun;
use App\Projects\Dtos\ProjectSelection;
use App\Shell\Commands\RetireShellRule\RetireShellRuleCommand;
use App\Shell\Commands\SaveShellRule\SaveShellRuleCommand;
use App\Shell\Data\ArgumentGrammar;
use App\Shell\Data\ProgramSpelling;
use App\Shell\Data\RuleScope;
use App\Shell\Data\ShellClassSet;
use App\Shell\Data\ShellRule;
use App\Shell\Enums\ShellClass;
use App\Shell\Models\ClassificationRule;
use Tests\Fixtures\Processes\AcmeDeclaration;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\Support\TestRunAdmissionFactory;
use Tests\Deprecated\TestCase;

/**
 * Retiring a rule makes an admission queued under it refuse on its start.
 */
#[TestsCommand(RetireShellRuleCommand::class)]
final class RetireShellRuleTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_retiring_a_rule_marks_a_queued_admission_stale(): void
    {
        config(['journal.processes.runner' => true]);
        $start = $this->journal->owner()->signedStart('Test agent');
        $queued = $this->admit(ActorReference::ofClass(Agent::class, $start->agent->id), 'printf queued');
        $this->journal->asOwner(
            new SaveShellRuleCommand('save-1', AcmeDeclaration::proposed($this->tidyRule()), 0, 'reviewed', projectSelectionKey: ProjectSelection::all()->key()),
        );

        $this->journal->asOwner(
            new RetireShellRuleCommand(ClassificationRule::query()->sole()->id, 1, 'not needed'),
        );

        $this->assertStringStartsWith('rule-revision-changed', $queued->refresh()->stale_reason);
    }

    private function admit(ActorReference $actor, string $line): ProcessRun
    {
        $admission = TestRunAdmissionFactory::of(line: $line);

        return ProcessRun::create(
            $actor,
            $admission,
        );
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
