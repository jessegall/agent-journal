<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Automation;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Some;
use App\Http\Data\PageActionData;
use App\Mcp\JournalServer;
use Closure;
use Domain\Automation\AutomationDomain;
use Domain\Automation\Commands\DecideAutomationReach\DecideAutomationReachCommand;
use Domain\Automation\Jobs\PerformCheck;
use Domain\Automation\Jobs\StartDueChecks;
use Domain\Automation\Mcp\Tools\RunAutomationTool;
use Domain\Automation\Models\Automation;
use Domain\Chat\ChatDomain;
use Domain\Core\Agents\Commands\ForceAgentCleanUp\ForceAgentCleanUpCommand;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Profiles\Commands\AddProfileAgent\AddProfileAgentCommand;
use Domain\Profiles\ProfilesDomain;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Domain\Projects\Models\Project;
use Domain\Projects\Tests\Support\SeedsAgentProjects;
use Domain\Tasks\Automation\OpenTaskOnCheck;
use Domain\Tasks\Commands\AssignTask\AssignTaskCommand;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Data\AssignTaskData;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\TaskReaderData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Jobs\EndTaskChecks;
use Domain\Tasks\Mcp\Tools\UpdateTaskTool;
use Domain\Tasks\Models\Task;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\TestWith;
use RuntimeException;
use Spatie\LaravelData\Optional;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[RequiresOptionalDomain(AutomationDomain::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
#[RequiresOptionalDomain(ProfilesDomain::class)]
#[TestSubject(OpenTaskOnCheck::class)]
final class OpenTaskOnCheckTest extends EngineTestCase
{
    use SeedsAgentProjects;
    use SeedsInbox;
    use SeedsProfiles;

    private const string COMMAND = 'test -f build/done';

    /**
     * @var list<ContainerStart>
     */
    private array $started = [];

    private string $agentId;

    public function test_a_check_that_is_not_approved_runs_nothing_and_needs_a_user(): void
    {
        [, , $taskId] = $this->blockedAgent(self::COMMAND);
        $this->runnerExits(0);

        $this->travel(30)->minutes();
        $this->app->call([new StartDueChecks(), 'handle']);

        Queue::assertNotPushed(PerformCheck::class);
        $this->assertSame([], $this->started);
        $task = Task::query()->findOrFail($taskId);
        $this->assertSame(TaskStatus::Blocked, $task->status);
        $this->assertSame(__('tasks.waits.approval.needed'), $task->waitLines()[0]->text);
        $this->assertTrue(Task::query()->whereKey($taskId)->needingUser()->exists());
    }

    public function test_an_approved_check_that_passes_opens_the_task_from_a_folder_it_only_reads(): void
    {
        [, $user, $taskId] = $this->blockedAgent(self::COMMAND);
        $this->approve($user);
        $this->runnerExits(0);

        $this->runDueCheck();

        $this->assertSame(TaskStatus::Open, Task::query()->findOrFail($taskId)->status);
        $this->assertDatabaseMissing('task_waits', ['task_id' => $taskId]);
        $this->assertTrue($this->started[0]->mounts[0]->isReadOnly);
        $this->assertTrue($this->started[0]->isOffline);
    }

    public function test_an_approved_check_that_fails_keeps_the_task_blocked(): void
    {
        [, $user, $taskId] = $this->blockedAgent(self::COMMAND);
        $this->approve($user);
        $this->runnerExits(1);

        $this->runDueCheck();

        $this->assertSame(TaskStatus::Blocked, Task::query()->findOrFail($taskId)->status);
        $this->assertDatabaseCount('automation_runs', 0);
    }

    public function test_a_command_that_cannot_run_three_times_in_a_row_is_said_on_the_task(): void
    {
        [, $user, $taskId] = $this->blockedAgent(self::COMMAND);
        $this->approve($user);
        $this->runnerExits(127);

        $this->runDueCheck();
        $this->runDueCheck();
        $this->assertSame(__('tasks.waits.check.line'), Task::query()->findOrFail($taskId)->waitLines()[0]->text);

        $this->runDueCheck();

        $reason = __('automation.check.reason.command_missing').' · '
            .__('automation.check.reason.exit_code', ['code' => 127]);
        $this->assertSame(
            __('tasks.waits.check.problem', ['reason' => $reason]),
            Task::query()->findOrFail($taskId)->waitLines()[0]->text,
        );
    }

    public function test_an_agent_that_only_reads_is_refused_a_command_that_writes(): void
    {
        [$agent, , $taskId] = $this->agentWithTask();
        $profile = $this->profile(['access' => ['onlyReads' => true]]);
        $this->dispatch(new AddProfileAgentCommand($profile->id, $agent->actorId()));

        $this->asActor($agent, static function () use ($taskId): void {
            JournalServer::tool(UpdateTaskTool::class, [
                'task' => $taskId,
                'status' => 'blocked',
                'reason' => 'Waits for the build.',
                'check' => 'rm -rf build',
            ])->assertHasErrors();
        });

        $this->assertDatabaseCount('automations', 0);
        $this->assertDatabaseMissing('task_waits', ['task_id' => $taskId]);

        $this->block($agent, $taskId, self::COMMAND);

        $this->assertDatabaseCount('automations', 1);
    }

    public function test_another_command_needs_a_new_approval_and_the_old_one_is_gone(): void
    {
        [$agent, $user, $taskId] = $this->blockedAgent(self::COMMAND);
        $this->approve($user);
        $first = Automation::query()->sole()->id;

        $this->block($agent, $taskId, self::COMMAND);
        $this->assertSame($first, Automation::query()->sole()->id);

        $this->block($agent, $taskId, self::COMMAND.' ');
        $this->block($agent, $taskId, 'test -f build/done2');

        $automation = Automation::query()->sole();
        $this->assertNotSame($first, $automation->id);
        $this->assertTrue($automation->awaitsDecision());
    }

    public function test_the_check_of_a_cleaned_up_agent_runs_no_command_and_ends(): void
    {
        [$agent, $user, $taskId] = $this->blockedAgent(self::COMMAND);
        $this->approve($user);
        $this->runnerExits(0);

        $this->asActor($user, fn () => $this->dispatch(new ForceAgentCleanUpCommand($this->agentId)));
        $this->runDueCheck();
        $this->app->call([new EndTaskChecks(), 'handle']);

        $this->assertSame([], $this->started);
        $this->assertDatabaseCount('automations', 0);
        $this->assertDatabaseMissing('task_waits', ['task_id' => $taskId]);
        $this->assertSame(TaskStatus::Blocked, Task::query()->findOrFail($taskId)->status);
    }

    public function test_a_check_ends_after_a_week_even_when_nobody_approved_it(): void
    {
        [, , $taskId] = $this->blockedAgent(self::COMMAND);

        $this->travel(8)->days();
        $this->app->call([new EndTaskChecks(), 'handle']);

        $this->assertDatabaseCount('automations', 0);
        $this->assertDatabaseMissing('task_waits', ['task_id' => $taskId]);
        $this->assertDatabaseHas('task_logs', ['text' => __('tasks.waits.approval.ended_after_week')]);
    }

    public function test_an_approval_lasts_a_week_however_often_the_task_is_blocked_again(): void
    {
        [$agent, $user, $taskId] = $this->blockedAgent(self::COMMAND);
        $this->approve($user);
        $first = Automation::query()->sole()->id;

        $this->travel(6)->days();
        $this->block($agent, $taskId, self::COMMAND);
        $this->assertSame($first, Automation::query()->sole()->id);

        $this->travel(2)->days();
        $this->block($agent, $taskId, self::COMMAND);

        $this->assertNotSame($first, Automation::query()->sole()->id);
        $this->assertTrue(Automation::query()->sole()->awaitsDecision());
    }

    public function test_the_week_of_a_check_counts_from_its_approval(): void
    {
        [, $user, $taskId] = $this->blockedAgent(self::COMMAND);
        $this->travel(6)->days();
        $this->approve($user);

        $this->travel(2)->days();
        $this->app->call([new EndTaskChecks(), 'handle']);

        $this->assertDatabaseCount('automations', 1);
        $this->assertDatabaseHas('task_waits', ['task_id' => $taskId]);
    }

    public function test_the_task_shows_the_command_to_who_may_approve_it_and_to_nobody_else(): void
    {
        $command = "test -f build/done # waits\ncat .env";
        [$agent, $user, $taskId] = $this->blockedAgent($command);
        $read = static fn (): array => TaskReaderData::fromTask(Task::query()->findOrFail($taskId))->notices;

        $shown = $this->asActor($user, $read)[0];
        $hidden = $this->asActor($agent, $read)[0];

        $this->assertSame($command, $shown->code->code);
        $this->assertSame(__('tasks.waits.approval.scripts_change'), $shown->text);
        $this->assertSame(__('tasks.waits.approval.about', ['project' => 'Atlas', 'minutes' => 5]), $shown->footnote);
        $this->assertInstanceOf(PageActionData::class, $shown->action);
        $this->assertSame(__('tasks.waits.approval.not_yours'), $hidden->text);
        $this->assertInstanceOf(Optional::class, $hidden->action);
        $this->assertInstanceOf(Optional::class, $hidden->code);
    }

    public function test_a_check_of_a_task_keeps_nothing_it_printed(): void
    {
        [, $user] = $this->blockedAgent(self::COMMAND);
        $this->approve($user);
        $this->runnerExits(1, 'APP_KEY=secret');

        $this->runDueCheck();

        $state = Automation::query()->sole()->check_state->getOrThrow(new RuntimeException('Never ran'));
        $this->assertSame('', $state->result->output);
    }

    #[TestWith(["\u{202E}", 'U+202E'])]
    #[TestWith(["\u{200B}", 'U+200B'])]
    #[TestWith(["\r", 'U+000D'])]
    #[TestWith(["\x1B", 'U+001B'])]
    public function test_a_command_with_a_hidden_character_is_refused(string $hidden, string $named): void
    {
        [$agent, , $taskId] = $this->agentWithTask();

        $this->asActor($agent, static function () use ($taskId, $hidden, $named): void {
            JournalServer::tool(UpdateTaskTool::class, [
                'task' => $taskId,
                'status' => 'blocked',
                'reason' => 'Waits for the build.',
                'check' => "test -f {$hidden}build",
            ])->assertHasErrors([__('automation.refused.hidden_character', ['letter' => $named])]);
        });

        $this->assertDatabaseCount('automations', 0);
    }

    public function test_line_ends_and_tabs_are_allowed_in_a_command(): void
    {
        $this->blockedAgent("test -f a &&\r\n\ttest -f b\n");

        $this->assertDatabaseCount('automations', 1);
    }

    public function test_an_agent_does_not_start_its_check_by_hand(): void
    {
        [$agent, $user] = $this->blockedAgent(self::COMMAND);
        $this->approve($user);
        $automation = Automation::query()->sole();

        $this->asActor($agent, static function () use ($automation): void {
            JournalServer::tool(RunAutomationTool::class, [
                'automation' => $automation->id,
                'version' => $automation->version,
                'requestKey' => 'now',
            ])->assertHasErrors([__('automation.refused.starts_by_itself')]);
        });

        $this->assertDatabaseCount('automation_runs', 0);
    }

    public function test_the_check_is_asked_in_a_chat_the_user_is_in(): void
    {
        [$agent, $user, $taskId] = $this->agentWithTask();
        $alone = $this->openInbox('Alone', [$agent]);
        $this->workInRun($agent, $alone->id);

        $this->block($agent, $taskId, self::COMMAND);
        $this->approve($user);

        $this->assertTrue(Automation::query()->sole()->permitsWork());
    }

    public function test_an_agent_that_shares_no_chat_with_its_user_is_refused_a_check(): void
    {
        [$agent, , $taskId] = $this->agentWithTask(isShared: false);

        $this->asActor($agent, static function () use ($taskId): void {
            JournalServer::tool(UpdateTaskTool::class, [
                'task' => $taskId,
                'status' => 'blocked',
                'reason' => 'Waits for the build.',
                'check' => self::COMMAND,
            ])->assertHasErrors([__('tasks.refused.check_needs_chat')]);
        });

        $this->assertDatabaseCount('automations', 0);
    }

    public function test_another_agent_that_blocks_the_task_asks_anew(): void
    {
        [, $user, $taskId] = $this->blockedAgent(self::COMMAND);
        $this->approve($user);
        $first = Automation::query()->sole()->id;

        $resource = $this->agentWithProjects(Project::query()->sole());
        $other = $this->app->make(ActorResolver::class)->actorOf($resource->actorId);
        $home = $this->openInbox('Other', [$user, $other]);
        $this->workInRun($other, $home->id);
        $this->asActor($user, fn () => $this->dispatch(new AssignTaskCommand($taskId, AssignTaskData::new($other->actorId()))));
        $this->block($other, $taskId, self::COMMAND);

        $automation = Automation::query()->sole();
        $this->assertNotSame($first, $automation->id);
        $this->assertTrue($automation->awaitsDecision());
    }

    public function test_a_task_that_is_opened_takes_its_check_with_it(): void
    {
        [$agent, , $taskId] = $this->blockedAgent(self::COMMAND);

        $this->asActor($agent, static function () use ($taskId): void {
            JournalServer::tool(UpdateTaskTool::class, ['task' => $taskId, 'status' => 'open'])->assertHasNoErrors();
        });

        $this->assertDatabaseCount('automations', 0);
    }

    /**
     * An agent in a chat of its user, with a task of its project that it blocked on the command.
     *
     * @return array{Actor, Actor, string}
     */
    private function blockedAgent(string $command): array
    {
        [$agent, $user, $taskId] = $this->agentWithTask();
        $this->block($agent, $taskId, $command);

        return [$agent, $user, $taskId];
    }

    /**
     * An agent in a chat of its user, with a task of its project.
     *
     * @return array{Actor, Actor, string}
     */
    private function agentWithTask(bool $isShared = true): array
    {
        Queue::fake([PerformCheck::class, StartWithNotice::class]);

        $user = $this->actor();
        $project = $this->readyProject();
        $resource = $this->agentWithProjects($project);
        $this->agentId = $resource->id;
        $agent = $this->app->make(ActorResolver::class)->actorOf($resource->actorId);
        $home = $this->openInbox('Talk', $isShared ? [$user, $agent] : [$agent]);
        $this->workInRun($agent, $home->id);

        return [$agent, $user, $this->taskIn($agent, $project)];
    }

    private function taskIn(Actor $agent, Project $project): string
    {
        $data = CreateTaskData::new(title: 'Build it', holder: $agent->actorId(), project: $project->id);

        return $this->asActor($agent, fn () => $this->dispatch(new CreateTaskCommand($data)))->id;
    }

    private function block(Actor $agent, string $taskId, string $command): void
    {
        $this->asActor($agent, static function () use ($taskId, $command): void {
            JournalServer::tool(UpdateTaskTool::class, [
                'task' => $taskId,
                'status' => 'blocked',
                'reason' => 'Waits for the build.',
                'check' => $command,
            ])->assertHasNoErrors();
        });
    }

    private function approve(Actor $user): void
    {
        $automation = Automation::query()->sole();
        $decision = new DecideAutomationReachCommand($automation->id, $automation->version, true);

        $this->asActor($user, fn () => $this->dispatch($decision));
    }

    private function runnerExits(int $code, string $printed = ''): void
    {
        $look = function (ContainerStart $start, int $seconds, Closure $receive) use ($code, $printed): Some {
            $this->started[] = $start;
            $receive($printed);

            return new Some($code);
        };

        $containers = $this->createStub(ShortLivedContainerRunner::class);
        $containers->method('probeImage')->willReturnCallback($look);

        $this->app->instance(ShortLivedContainerRunner::class, $containers);
    }

    /**
     * Lets the next check come due and runs the job it put in the line, if it put one there.
     */
    private function runDueCheck(): void
    {
        $this->travel(6)->minutes();
        $this->app->call([new StartDueChecks(), 'handle']);

        foreach (Automation::query()->get() as $automation) {
            foreach ($automation->check_attempt as $attempt) {
                $job = new PerformCheck($automation->id, $attempt, $automation->edited_version);

                $this->app->call([$job, 'handle']);
            }
        }
    }
}
