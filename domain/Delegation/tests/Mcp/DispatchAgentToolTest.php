<?php

declare(strict_types=1);

namespace Domain\Delegation\Tests\Mcp;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Some;
use App\Engine\Projects\WorkingFolderReader;
use App\Engine\Sessions\CurrentRun;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRun;
use App\Mcp\JournalServer;
use Domain\Core\Agents\Commands\DeleteAgent\DeleteAgentCommand;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Data\DeleteAgentData;
use Domain\Core\Agents\Enums\SubagentType;
use Domain\Core\Agents\Exceptions\AgentRefused;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Delegation\Exceptions\DelegationRefused;
use Domain\Delegation\Mcp\Tools\DispatchAgentTool;
use Domain\Profiles\Commands\AddProfileAgent\AddProfileAgentCommand;
use Domain\Projects\Enums\CheckoutRole;
use Domain\Projects\Enums\FolderMode;
use Domain\Projects\Enums\ProjectCheckoutStatus;
use Domain\Projects\Enums\WorkspaceMode;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Jobs\PrepareProjectCheckout;
use Domain\Projects\Tests\Support\SeedsNativeHosts;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Exceptions\TaskRefused;
use Domain\Tasks\Resources\TaskResource;
use Domain\Tasks\TasksDomain;
use Domain\Toolkits\Exceptions\ToolkitRefused;
use Domain\Toolkits\Resources\ToolkitImageResource;
use Domain\Toolkits\Tests\Support\SeedsToolkitImages;
use Illuminate\Support\Facades\Queue;
use Laravel\Mcp\Server\Testing\TestResponse;
use Override;
use Tests\Support\Attributes\ToolTest;
use Tests\Support\EngineTestCase;

#[ToolTest(DispatchAgentTool::class)]
final class DispatchAgentToolTest extends EngineTestCase
{
    use SeedsNativeHosts;
    use SeedsToolkitImages;

    private const string WORK = "Review the checkout changes.\n\nRead `src/` and say what breaks.";

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake([ReplyToMessage::class, PrepareProjectCheckout::class]);
    }

    public function test_one_call_starts_a_named_reader_with_the_work_as_its_first_message(): void
    {
        [$host, $checkout] = $this->hostWithCheckout();

        $this->dispatchAs($host, $this->mountedRunOf($host, 'claude'), [
            'profile' => $this->readerProfile(),
            'role' => '  Ada  ',
            'work' => self::WORK,
        ])->assertHasNoErrors()->assertSee($checkout->project_id)->assertDontSee('"project":');

        $this->assertDatabaseHas('agents', [
            'role' => 'Ada',
            'parent_id' => $host->id,
            'subagent_type' => SubagentType::Journal->value,
        ]);

        $this->assertDatabaseHas('messages', ['body' => self::WORK]);

        $this->assertDatabaseHas('project_checkouts', [
            'role' => CheckoutRole::Reader->value,
            'shared_from_id' => $checkout->id,
        ]);

        $this->assertDatabaseCount('agent_assignments', 1);

        Queue::assertPushed(
            ReplyToMessage::class,
            static fn (ReplyToMessage $reply): bool => $reply->actorId !== $host->actorId,
        );
    }

    public function test_a_repeated_call_gives_back_the_first_child(): void
    {
        [$host] = $this->hostWithCheckout();
        $runId = $this->mountedRunOf($host, 'claude');

        $arguments = [
            'profile' => $this->readerProfile(),
            'role' => 'Ada',
            'work' => self::WORK,
            'requestKey' => 'review',
        ];

        $first = $this->dispatchAs($host, $runId, $arguments);
        $again = $this->dispatchAs($host, $runId, $arguments);

        $first->assertHasNoErrors();
        $again->assertHasNoErrors();
        $this->assertDatabaseCount('agent_assignments', 1);
        $this->assertDatabaseCount('agents', 2);
    }

    public function test_a_subagent_that_changes_files_gets_a_worktree_on_its_own_branch(): void
    {
        [$host, $checkout] = $this->hostWithCheckout();
        $runId = $this->mountedRunOf($host, 'claude');

        $writer = $this->profile([
            'driver' => 'codex',
            'model' => 'gpt-6-luna',
            'effort' => 'low',
        ])->id;

        $this->dispatchAs($host, $runId, [
            'profile' => $writer,
            'role' => 'Ada',
            'work' => self::WORK,
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('project_checkouts', [
            'project_id' => $checkout->project_id,
            'mode' => FolderMode::Worktree->value,
            'role' => CheckoutRole::Ordinary->value,
            'status' => ProjectCheckoutStatus::Preparing->value,
        ]);

        $this->assertDatabaseMissing('project_checkouts', ['shared_from_id' => $checkout->id]);
        Queue::assertPushed(PrepareProjectCheckout::class);
    }

    public function test_a_subagent_starts_on_the_image_its_parent_names_and_never_on_one_without_a_good_build(): void
    {
        [$host] = $this->hostWithCheckout();
        $runId = $this->mountedRunOf($host, 'claude');

        $created = $this->asActor($host, fn (): ToolkitImageResource => $this->createImage('Web tools'));
        $image = $this->storedImage($created);

        $arguments = [
            'profile' => $this->readerProfile(),
            'role' => 'Ada',
            'work' => self::WORK,
            'image' => $image->id,
        ];

        $this->dispatchAs($host, $runId, $arguments)->assertHasErrors([
            ToolkitRefused::imageNotBuilt('Web tools')->getMessage(),
        ]);

        $this->assertDatabaseCount('agents', 1);

        $this->keepAsBuilt($created);

        $this->dispatchAs($host, $runId, $arguments)->assertHasNoErrors();

        $this->assertDatabaseHas('toolkit_image_choices', [
            'actor_id' => $this->newestSubagentIn('7')->actorId,
            'toolkit_image_id' => $image->id,
        ]);
    }

    public function test_a_writer_in_the_parents_folder_is_refused_and_nothing_is_made(): void
    {
        [$host] = $this->hostWithCheckout();
        $runId = $this->mountedRunOf($host, 'claude');

        $writer = $this->profile([
            'driver' => 'codex',
            'model' => 'gpt-6-luna',
            'effort' => 'low',
        ])->id;

        $arguments = [
            'profile' => $writer,
            'role' => 'Ada',
            'work' => self::WORK,
            'workspaceMode' => 'direct',
        ];

        $this->dispatchAs($host, $runId, $arguments)->assertHasErrors([
            DelegationRefused::writerNeedsTree()->getMessage(),
        ]);

        $this->assertDatabaseCount('agents', 1);
        $this->assertDatabaseCount('messages', 0);
    }

    public function test_a_retry_after_the_subagent_was_deleted_is_refused_and_a_new_key_starts_fresh_work(): void
    {
        [$host] = $this->hostWithCheckout();
        $runId = $this->mountedRunOf($host, 'claude');

        $arguments = [
            'profile' => $this->readerProfile(),
            'role' => 'Ada',
            'work' => self::WORK,
            'requestKey' => 'review',
        ];

        $agents = $this->domain(AgentsApi::class);

        $this->dispatchAs($host, $runId, $arguments)->assertHasNoErrors();

        $this->dispatch(new DeleteAgentCommand($this->newestSubagentIn('7')->id, DeleteAgentData::new()));

        $this->dispatchAs($host, $runId, $arguments)->assertHasErrors([
            DelegationRefused::assignmentGone()->getMessage(),
        ]);

        $this->dispatchAs($host, $runId, [
            ...$arguments,
            'requestKey' => 'review-again',
        ])->assertHasNoErrors();
    }

    public function test_a_key_that_is_used_again_for_other_work_is_refused_and_starts_nobody(): void
    {
        [$host] = $this->hostWithCheckout();
        $runId = $this->mountedRunOf($host, 'claude');

        $arguments = [
            'profile' => $this->readerProfile(),
            'role' => 'Ada',
            'work' => self::WORK,
            'requestKey' => 'review',
        ];

        $this->dispatchAs($host, $runId, $arguments)->assertHasNoErrors();

        $this->dispatchAs($host, $runId, [
            ...$arguments,
            'work' => 'Write the manual.',
        ])->assertHasErrors([AgentRefused::keyReused()->getMessage()]);

        $this->assertDatabaseCount('agent_assignments', 1);
    }

    public function test_a_storage_refusal_after_the_subagent_was_started_leaves_no_agent_or_message(): void
    {
        [$host] = $this->hostWithCheckout();
        $runId = $this->mountedRunOf($host, 'claude');

        $writer = $this->profile([
            'driver' => 'codex',
            'model' => 'gpt-6-luna',
            'effort' => 'low',
        ])->id;

        config(['projects.volume_bytes' => PHP_INT_MAX]);

        $this->dispatchAs($host, $runId, [
            'profile' => $writer,
            'role' => 'Ada',
            'work' => self::WORK,
        ])->assertHasErrors();

        $this->assertDatabaseCount('agents', 1);
        $this->assertDatabaseCount('messages', 0);
        $this->assertDatabaseCount('agent_assignments', 0);
    }

    public function test_the_model_and_effort_given_to_the_dispatch_win_over_the_profiles(): void
    {
        [$host] = $this->hostWithCheckout();

        $this->dispatchAs($host, $this->mountedRunOf($host, 'claude'), [
            'profile' => $this->readerProfile(),
            'role' => 'Ada',
            'work' => self::WORK,
            'model' => 'gpt-6.3-astra',
            'effort' => 'high',
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('agents', ['role' => 'Ada', 'model' => 'gpt-6.3-astra', 'effort' => 'high']);
    }

    public function test_a_named_provider_brings_its_own_model_and_effort_and_refuses_a_model_of_another(): void
    {
        [$host] = $this->hostWithCheckout();
        $runId = $this->mountedRunOf($host, 'claude');

        $this->heldAccount(new ClaudeAccountProvider(), 'Claude');

        $arguments = [
            'profile' => $this->readerProfile(),
            'role' => 'Ada',
            'work' => self::WORK,
            'provider' => 'claude',
        ];

        $this->dispatchAs($host, $runId, [...$arguments, 'model' => 'gpt-6.3-astra'])->assertSee('sonnet');
        $this->dispatchAs($host, $runId, [...$arguments, 'provider' => 'gemini'])->assertHasErrors();
        $this->assertDatabaseCount('agents', 1);

        $this->dispatchAs($host, $runId, $arguments)->assertHasNoErrors();

        $claude = new ClaudeAccountProvider();

        $this->assertDatabaseHas('agent_assignments', [
            'provider' => 'claude',
            'model' => $claude->models()[0]->value,
            'effort' => $claude->defaultEffort()->key(),
            'workspace_mode' => WorkspaceMode::Direct->value,
        ]);
    }

    public function test_the_same_key_with_another_model_is_refused(): void
    {
        [$host] = $this->hostWithCheckout();
        $runId = $this->mountedRunOf($host, 'claude');

        $arguments = [
            'profile' => $this->readerProfile(),
            'role' => 'Ada',
            'work' => self::WORK,
            'requestKey' => 'review',
        ];

        $this->dispatchAs($host, $runId, $arguments)->assertHasNoErrors();
        $this->dispatchAs($host, $runId, [...$arguments, 'model' => 'gpt-6.3-astra'])->assertHasErrors();
        $this->assertDatabaseCount('agent_assignments', 1);
    }

    public function test_a_model_no_account_runs_is_refused_with_the_models_there_are(): void
    {
        [$host] = $this->hostWithCheckout();

        $response = $this->dispatchAs($host, $this->mountedRunOf($host, 'claude'), [
            'profile' => $this->readerProfile(),
            'role' => 'Ada',
            'work' => self::WORK,
            'model' => 'gpt-9',
        ]);

        $response->assertSee('gpt-6.1-terra');
        $this->assertDatabaseCount('agents', 1);
    }

    public function test_an_argument_the_tool_does_not_take_is_refused(): void
    {
        [$host] = $this->hostWithCheckout();

        $this->dispatchAs($host, $this->mountedRunOf($host, 'claude'), [
            'profile' => $this->readerProfile(),
            'role' => 'Ada',
            'work' => self::WORK,
            'project' => '7',
        ])
            ->assertHasErrors([__('core.mcp.unknown_arguments', ['names' => 'project'])]);

        $this->assertDatabaseCount('agents', 1);
    }

    public function test_a_caller_whose_profile_does_not_allow_subagents_is_refused(): void
    {
        [$host] = $this->hostWithCheckout();
        $runId = $this->mountedRunOf($host, 'claude');

        $codexProfile = $this->profile([
            'driver' => 'codex',
            'model' => 'gpt-6-luna',
            'effort' => 'low',
        ]);

        $this->dispatch(new AddProfileAgentCommand($codexProfile->id, $host->actorId));

        $this->dispatchAs($host, $runId, [
            'profile' => $this->readerProfile(),
            'role' => 'Ada',
            'work' => self::WORK,
        ])
            ->assertHasErrors([__('profiles.prompts.dispatch_off')]);

        $this->assertDatabaseCount('agents', 1);
    }

    public function test_a_subagent_of_an_agent_without_a_project_only_reads(): void
    {
        [$host] = $this->hostWithCheckout();
        $folder = new Some(WorkingFolderReader::SCRATCH_FOLDER);
        $runId = $this->runOf($host->actorId, 'claude', $folder, type: DriverRunType::Turn);

        $this->dispatchAs($host, $runId, [
            'profile' => $this->profile(['driver' => 'codex', 'model' => 'gpt-6-luna', 'effort' => 'low'])->id,
            'role' => 'Ada',
            'work' => self::WORK,
        ])
            ->assertHasNoErrors();

        $this->dispatchAs($host, $runId, [
            'profile' => $this->readerProfile(),
            'role' => 'Grace',
            'work' => self::WORK,
            'workspaceMode' => WorkspaceMode::Worktree->value,
        ])
            ->assertHasErrors([ProjectRefused::noCheckout()->getMessage()]);

        $this->assertDatabaseCount('agents', 2);
    }

    public function test_the_longest_name_fits_and_one_more_character_is_refused(): void
    {
        [$host] = $this->hostWithCheckout();
        $runId = $this->mountedRunOf($host, 'claude');
        $profile = $this->readerProfile();

        $this->dispatchAs($host, $runId, [
            'profile' => $profile,
            'role' => str_repeat('a', 120),
            'work' => self::WORK,
        ])->assertHasNoErrors();

        $this->dispatchAs($host, $runId, [
            'profile' => $profile,
            'role' => str_repeat('a', 121),
            'work' => self::WORK,
        ])->assertHasErrors();

        $this->assertDatabaseCount('agents', 2);
    }

    public function test_a_subagent_started_for_a_task_has_it_and_the_same_words_for_another_task_start_another(): void
    {
        [$host] = $this->hostWithCheckout();
        $runId = $this->mountedRunOf($host, 'claude');
        $first = $this->taskOf($host, 'Fix the socket');
        $second = $this->taskOf($host, 'Write the docs');

        $arguments = [
            'profile' => $this->readerProfile(),
            'role' => 'Ada',
            'work' => self::WORK,
        ];

        $this->dispatchAs($host, $runId, [...$arguments, 'task' => $first->id])->assertHasNoErrors();

        $ada = $this->newestSubagentIn('7');

        $this->assertDatabaseHas('tasks', [
            'id' => $first->id,
            'holder_actor_id' => $ada->actorId,
        ]);

        $this->assertDatabaseHas('messages', [
            'body' => self::WORK."\n\nThis work is task {$first->number} \"Fix the socket\" (task:{$first->id})."
                .' It is yours: read it with task_overview, start it with tasks_update, log on it and finish it.',
        ]);

        $this->dispatchAs($host, $runId, [...$arguments, 'task' => $first->id])->assertHasNoErrors();

        $this->assertDatabaseCount('agent_assignments', 1);

        $this->dispatchAs($host, $runId, [...$arguments, 'task' => $second->id])->assertHasNoErrors();

        $this->assertDatabaseCount('agent_assignments', 2);
        $this->assertDatabaseMissing('tasks', ['holder_actor_id' => $host->actorId]);
    }

    public function test_a_task_of_another_starts_no_subagent(): void
    {
        [$host] = $this->hostWithCheckout();
        $task = $this->taskOf($this->actor(), 'Buy a domain');

        $this->dispatchAs($host, $this->mountedRunOf($host, 'claude'), [
            'profile' => $this->readerProfile(),
            'role' => 'Ada',
            'work' => self::WORK,
            'task' => $task->id,
        ])->assertHasErrors([TaskRefused::heldByAnother((string) $task->number, 'Tester')->messageForAgent()]);

        $this->assertDatabaseCount('agents', 1);
    }

    public function test_without_tasks_a_subagent_starts_for_no_task(): void
    {
        [$host] = $this->hostWithCheckout();
        $runId = $this->mountedRunOf($host, 'claude');
        $task = $this->taskOf($host, 'Fix the socket');

        $arguments = [
            'profile' => $this->readerProfile(),
            'role' => 'Ada',
            'work' => self::WORK,
        ];

        config(['journal.domains' => array_values(array_diff(config('journal.domains'), [TasksDomain::class]))]);

        $this->restartDomains();

        $this->dispatchAs($host, $runId, [...$arguments, 'task' => $task->id])
            ->assertHasErrors([DelegationRefused::noTasks()->getMessage()]);

        $this->assertDatabaseCount('agents', 1);

        $this->dispatchAs($host, $runId, $arguments)->assertHasNoErrors();

        $this->assertDatabaseCount('agents', 2);
    }

    /**
     * An open task of the actor.
     */
    private function taskOf(Actor $actor, string $title): TaskResource
    {
        $command = new CreateTaskCommand(CreateTaskData::new(title: $title, brief: 'Do it well.'));

        return $this->asActor($actor, fn (): TaskResource => $this->dispatch($command));
    }

    /**
     * The id of a profile on the host's driver whose agents only read.
     */
    private function readerProfile(): string
    {
        $values = [
            'driver' => 'codex',
            'model' => 'gpt-6-luna',
            'effort' => 'low',
            'access' => ['tools' => ['read']],
        ];

        return $this->profile($values)->id;
    }

    /**
     * Calls agents_dispatch as the host, from inside its run.
     *
     * @param  AgentResource  $host
     * @param  string  $runId
     * @param  array<string, string>  $arguments
     * @return TestResponse
     */
    private function dispatchAs(AgentResource $host, string $runId, array $arguments): TestResponse
    {
        return $this->asActor($host, function () use ($runId, $arguments): TestResponse {
            $this->app->make(CurrentRun::class)->enter(DriverRun::query()->findOrFail($runId)->asResource());

            return JournalServer::tool(DispatchAgentTool::class, $arguments);
        });
    }
}
