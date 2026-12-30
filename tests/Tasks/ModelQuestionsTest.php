<?php

declare(strict_types=1);

namespace Tests\Tasks;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Drivers\Claude\TerminalDriver;
use App\Drivers\Codex\AppServerDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Some;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Mcp\JournalServer;
use App\Mcp\Tools\ConfirmTool;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Profiles\Commands\AddProfileAgent\AddProfileAgentCommand;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Mcp\Tools\AssignManyTasksTool;
use Domain\Tasks\Mcp\Tools\AssignTaskTool;
use Domain\Tasks\Resources\TaskResource;
use Domain\Tasks\Support\ModelQuestions;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ModelQuestions::class)]
final class ModelQuestionsTest extends EngineTestCase
{
    use SeedsAssignments;
    use SeedsProfiles;

    private const string REASON = 'Only Ada knows these routes.';

    public function test_a_task_below_the_level_of_the_model_asks_and_goes_on_with_a_logged_reason(): void
    {
        [$parent, $child] = $this->familyOn('gpt-6.2-sol');
        $task = $this->taskOf($parent, 'Read the routes', 2);
        $id = (string) Str::freezeUlids();

        $arguments = [
            'task' => $task->id,
            'holder' => $child->id,
        ];

        $this->asActor($parent, static fn () => JournalServer::tool(AssignTaskTool::class, $arguments)
            ->assertHasNoErrors()
            ->assertSee(['(2 of 5)', 'Sol 6.2', 'Luna 6', "\"confirm\":\"{$id}\""]));

        Str::createUlidsNormally();

        $this->assertDatabaseMissing('tasks', ['holder_actor_id' => $child->actorId]);

        $confirmation = [
            'id' => $id,
            'answer' => self::REASON,
        ];

        $this->asActor($parent, static fn () => JournalServer::tool(ConfirmTool::class, $confirmation)
            ->assertHasNoErrors());

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'holder_actor_id' => $child->actorId,
        ]);

        $line = __('tasks.model_log.line', [
            'model' => 'Sol 6.2',
            'reason' => self::REASON,
        ]);

        $this->assertDatabaseHas('task_logs', ['text' => $line]);
    }

    public function test_a_task_reference_keeps_its_type_when_the_agent_assigns_it(): void
    {
        [$parent, $child] = $this->familyOn('gpt-6.2-sol');
        $task = $this->taskOf($parent, 'Read the routes', 2);
        $id = (string) Str::freezeUlids();

        $arguments = [
            'task' => "task:{$task->id}",
            'holder' => $child->id,
        ];

        $this->asActor($parent, static fn () => JournalServer::tool(AssignTaskTool::class, $arguments)
            ->assertHasNoErrors()
            ->assertSee("\"confirm\":\"{$id}\""));

        Str::createUlidsNormally();

        $this->asActor($parent, static fn () => JournalServer::tool(ConfirmTool::class, [
            'id' => $id,
            'answer' => self::REASON,
        ])->assertHasNoErrors());

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'holder_actor_id' => $child->actorId,
        ]);
    }

    public function test_a_model_of_claude_asks_the_same_way(): void
    {
        [$parent, $child] = $this->familyOn('gpt-6-luna', $this->claudeAgentOn('opus'));
        $task = $this->taskOf($parent, 'Read the routes', 1);

        $arguments = [
            'task' => $task->id,
            'holder' => $child->id,
        ];

        $this->asActor($parent, static fn () => JournalServer::tool(AssignTaskTool::class, $arguments)
            ->assertHasNoErrors()
            ->assertSee(['"question":', 'Opus']));
    }

    public function test_a_hard_task_the_agents_own_model_and_the_users_own_level_never_ask(): void
    {
        [$parent, $child] = $this->familyOn('gpt-6.2-sol');
        $hard = $this->taskOf($parent, 'Design the routes', 4);
        $simple = $this->taskOf($parent, 'Read the routes', 2);

        $this->assertNotAsked($parent, $hard, $child);
        $this->assertNotAsked($child, $this->taskOf($child, 'Check the routes', 2), $child);

        $profile = $this->profile([
            'driver' => 'codex',
            'model' => 'gpt-6.2-sol',
            'effort' => 'low',
        ]);

        $this->dispatch(new AddProfileAgentCommand($profile->id, $child->actorId));

        $this->assertNotAsked($parent, $simple, $child);
    }

    public function test_the_users_own_level_counts_over_the_one_the_journal_ships(): void
    {
        [$parent, $child] = $this->familyOn('gpt-6.2-sol');

        $this->dispatch(new UpdateSettingCommand('models.codex.sol.level', '2'));

        $this->assertNotAsked($parent, $this->taskOf($parent, 'Read the routes', 2), $child);
    }

    public function test_a_task_without_a_complexity_is_given_and_the_answer_says_to_give_it_one(): void
    {
        [$parent, $child] = $this->familyOn('gpt-6.2-sol');
        $task = $this->dispatchAsTask($parent, CreateTaskData::new(title: 'Read', brief: 'All of it.'));

        $arguments = [
            'task' => $task->id,
            'holder' => $child->id,
        ];

        $this->asActor($parent, static fn () => JournalServer::tool(AssignTaskTool::class, $arguments)
            ->assertHasNoErrors()
            ->assertSee(trans_choice('tasks.prompts.no_complexity', 1, ['numbers' => $task->number]))
            ->assertDontSee('"question":'));
    }

    public function test_a_list_gets_one_question_and_none_of_its_tasks_is_given(): void
    {
        [$parent, $child] = $this->familyOn('gpt-6.2-sol');
        $first = $this->taskOf($parent, 'Read the routes', 2);
        $second = $this->taskOf($parent, 'Count the routes', 1);
        $third = $this->taskOf($parent, 'Design the routes', 5);

        $arguments = [
            'tasks' => [$first->id, $second->id, $third->id],
            'holder' => $child->id,
        ];

        $this->asActor($parent, static fn () => JournalServer::tool(AssignManyTasksTool::class, $arguments)
            ->assertHasNoErrors()
            ->assertSee("Tasks {$first->number}, {$second->number} are simpler"));

        $this->assertDatabaseMissing('tasks', ['holder_actor_id' => $child->actorId]);
    }

    /**
     * A parent on Codex and its child agent on the model.
     *
     * @param  string  $model
     * @param  AgentResource|null  $child
     * @return array{AgentResource, AgentResource}
     */
    private function familyOn(string $model, AgentResource|null $child = null): array
    {
        Queue::fake();

        $data = CreateAgentData::new(driver: AppServerDriver::class, model: $model, effort: 'low');
        $child ??= $this->dispatch(new CreateAgentCommand($this->codexAccount('Child'), $data));

        [$parent, $child] = $this->assignedFamily(new Some($child));

        return [$parent, $child];
    }

    /**
     * An agent of Claude on the model.
     */
    private function claudeAgentOn(string $model): AgentResource
    {
        Queue::fake();

        $accountId = $this->heldAccount(new ClaudeAccountProvider(), 'Claude');
        $data = CreateAgentData::new(driver: TerminalDriver::class, model: $model, effort: 'low');

        return $this->dispatch(new CreateAgentCommand($accountId, $data));
    }

    /**
     * A task of the parent with the complexity.
     */
    private function taskOf(AgentResource $parent, string $title, int $complexity): TaskResource
    {
        $data = CreateTaskData::new(title: $title, brief: 'All of it.', complexity: $complexity);

        return $this->dispatchAsTask($parent, $data);
    }

    /**
     * The task the parent makes of the data.
     */
    private function dispatchAsTask(Actor $parent, CreateTaskData $data): TaskResource
    {
        return $this->asActor($parent, fn (): TaskResource => $this->dispatch(new CreateTaskCommand($data)));
    }

    /**
     * Fails when giving the task to the child asks a question.
     */
    private function assertNotAsked(AgentResource $parent, TaskResource $task, AgentResource $child): void
    {
        $arguments = [
            'task' => $task->id,
            'holder' => $child->id,
        ];

        $this->asActor($parent, static fn () => JournalServer::tool(AssignTaskTool::class, $arguments)
            ->assertHasNoErrors()
            ->assertDontSee('"question":'));
    }
}
