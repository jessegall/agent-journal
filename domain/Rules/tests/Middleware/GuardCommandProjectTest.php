<?php

declare(strict_types=1);

namespace Domain\Rules\Tests\Middleware;

use App\Actors\Contracts\CurrentActor;
use App\Bus\CommandCall;
use App\Bus\Exceptions\CrossProjectWrite;
use App\Bus\Middleware\GuardCommandProject;
use App\Projects\CurrentProject;
use App\Projects\Dtos\ProjectOwner;
use App\Projects\Dtos\ProjectSelection;
use App\Records\Exceptions\RecordUnavailable;
use App\Shell\Enums\ReceiptStatus;
use Domain\Rules\Commands\ProposeRule\ProposeRuleCommand;
use Domain\Rules\Models\Rule;
use Domain\Rules\RulesDomain;
use Tests\Fixtures\Projects\OwnedWrite;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsMiddleware;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\Support\Seeding\NoProject;
use Tests\Deprecated\TestCase;

/**
 * A command that writes a project's record passes only where its sender works: one selected project writes only
 * there and Global only for the owner, All writes any existing project or Global, and None writes nothing.
 */
#[TestsMiddleware(GuardCommandProject::class)]
final class GuardCommandProjectTest extends TestCase
{
    use RefreshHookDatabase;

    /**
     * The domains these tests use beside core: a rule proposal is the command that names a project.
     */
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(RulesDomain::class);
    }

    private const string PASSED = 'passed';

    private const string MISSING_PROJECT = '01jd8x0g9m3qz6v4k2t7r5w1cz';

    public function test_an_agent_naming_another_project_is_refused_with_a_receipt_and_no_record(): void
    {
        $this->journal->owner()->project('Shop')->agent('Ada')->actAs('Ada');
        $command = new ProposeRuleCommand(text: 'stranger', reason: 'a rule for another project', projectId: $this->journal->projectCalled('Shop')->id);

        $this->journal->assertRefused(CrossProjectWrite::class, fn () => $this->journal->run($command, 'key-1')->get());

        $receipt = $this->journal->commandReceipt($command, 'key-1');
        $this->journal->assertReceiptStatus(
            $receipt,
            ReceiptStatus::Refused,
        );

        $this->assertSame(0, Rule::query()->withoutGlobalScopes()->where('text', 'stranger')->count());
    }

    public function test_an_agent_writes_its_project_and_not_global(): void
    {
        $this->journal->owner()->agent('Ada')->actAs('Ada');
        $agentProject = $this->journal->agentCalled('Ada')->project_id;

        $this->assertSame(self::PASSED, $this->guard(ProjectOwner::forProject($agentProject)));
        $this->assertGuardRefuses(ProjectOwner::global());
    }

    public function test_an_owner_on_one_project_writes_it_and_global_but_not_another(): void
    {
        $this->journal->owner()->project('Shop')->project('Blog')->selectProject('Shop');

        $this->assertSame(self::PASSED, $this->guard(ProjectOwner::forProject($this->projectId('Shop'))));
        $this->assertSame(self::PASSED, $this->guard(ProjectOwner::global()));
        $this->assertGuardRefuses(ProjectOwner::forProject($this->projectId('Blog')));
    }

    public function test_the_owner_in_all_projects_writes_any_existing_project_or_global(): void
    {
        $this->journal->owner()->project('Shop')->inAllProjects();

        $this->assertSame(self::PASSED, $this->guard(ProjectOwner::forProject($this->projectId('Shop'))));
        $this->assertSame(self::PASSED, $this->guard(ProjectOwner::global()));
    }

    public function test_a_project_that_does_not_exist_is_refused_as_unavailable(): void
    {
        $this->journal->owner()->inAllProjects();
        $command = new ProposeRuleCommand(text: 'stranger', reason: 'a rule for a missing project', projectId: self::MISSING_PROJECT);

        $this->journal->assertRefused(RecordUnavailable::class, fn () => $this->journal->run($command)->get());
    }

    public function test_work_pinned_to_an_agent_writes_only_that_agents_project(): void
    {
        $this->journal->owner()->project('Shop')->agent('Ada');
        $agentProject = $this->journal->agentCalled('Ada')->project_id;
        $store = $this->app->make(CurrentProject::class);

        $projectSelection = ProjectSelection::of($agentProject);
        $store->within($projectSelection, function () use ($agentProject): void {
            $this->assertSame(self::PASSED, $this->guard(ProjectOwner::forProject($agentProject)));
            $this->assertGuardRefuses(ProjectOwner::forProject($this->projectId('Shop')));
        });
    }

    public function test_an_unassigned_agent_writes_only_global_under_its_selection(): void
    {
        $this->journal->owner()->agent('Ada', project: new NoProject())->actAs('Ada');

        $this->assertSame(self::PASSED, $this->guard(ProjectOwner::global()));
        $this->assertGuardRefuses(ProjectOwner::forProject($this->localProject()->id));

        $current = $this->app->make(CurrentProject::class);

        $current->within(ProjectSelection::forUnassignedAgent('another agent'), function (): void {
            $this->assertGuardRefuses(ProjectOwner::global());
        });

        $current->within(ProjectSelection::none(), function (): void {
            $this->assertGuardRefuses(ProjectOwner::global());
        });
    }

    public function test_none_writes_nothing(): void
    {
        $this->journal->owner()->project('Shop');

        $this->app->make(CurrentProject::class)->within(ProjectSelection::none(), function (): void {
            $this->assertGuardRefuses(ProjectOwner::forProject($this->projectId('Shop')));
            $this->assertGuardRefuses(ProjectOwner::global());
        });
    }

    private function guard(ProjectOwner $owner): mixed
    {
        $command = new OwnedWrite($owner);
        $actor = $this->app->make(CurrentActor::class)->actor();
        $call = CommandCall::of(
            $command,
            'core',
            false,
            $actor,
        );

        return $this->app->make(GuardCommandProject::class)->handle($call, fn (): string => self::PASSED);
    }

    private function assertGuardRefuses(ProjectOwner $owner): void
    {
        $this->journal->assertRefused(CrossProjectWrite::class, fn () => $this->guard($owner));
    }

    private function projectId(string $name): string
    {
        return $this->journal->projectCalled($name)->id;
    }
}
