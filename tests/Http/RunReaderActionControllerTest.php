<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Bus\Command;
use App\Engine\Domains\RootModel;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Controllers\RunReaderActionController;
use Domain\Chat\Commands\CreateChatMark\CreateChatMarkCommand;
use Domain\Chat\Commands\ShowRecord\ShowRecordCommand;
use Domain\Chat\Commands\UndockItems\UndockItemsCommand;
use Domain\Comments\Commands\CreateComment\CreateCommentCommand;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Models\Document;
use Domain\Integrations\Commands\CreateIntegrationAccount\CreateIntegrationAccountCommand;
use Domain\Integrations\Commands\StartCloneAttempt\StartCloneAttemptCommand;
use Domain\Integrations\Commands\UpdateIntegrationAccount\UpdateIntegrationAccountCommand;
use Domain\Integrations\Commands\UpdateRepositoryImport\UpdateRepositoryImportCommand;
use Domain\Memory\Commands\CreateMemory\CreateMemoryCommand;
use Domain\Memory\Models\Memory;
use Domain\Plans\Commands\CreatePlan\CreatePlanCommand;
use Domain\Plans\Models\Plan;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Models\Project;
use Domain\Rules\Commands\CreateRule\CreateRuleCommand;
use Domain\Rules\Models\Rule;
use Domain\Scripts\Commands\CreateScript\CreateScriptCommand;
use Domain\Scripts\Models\Script;
use Domain\Skills\Commands\CreateSkill\CreateSkillCommand;
use Domain\Skills\Models\Skill;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Models\Task;
use PHPUnit\Framework\Attributes\DataProvider;

#[Tests(RunReaderActionController::class)]
final class RunReaderActionControllerTest extends EngineTestCase
{
    public function test_a_command_only_the_journal_dispatches_is_not_found_by_its_name(): void
    {
        $this->actor();

        foreach ([
            CreateChatMarkCommand::class,
            ShowRecordCommand::class,
            CreateIntegrationAccountCommand::class,
            UpdateIntegrationAccountCommand::class,
            StartCloneAttemptCommand::class,
            UpdateRepositoryImportCommand::class,
        ] as $command) {
            $this->withExceptionHandling()->post(ReaderActionAddress::of($command, 'nothing'))->assertNotFound();
        }

        $this->assertDatabaseCount('chat_marks', 0);
        $this->assertDatabaseCount('integration_accounts', 0);
    }

    public function test_an_action_runs_its_command_on_the_record_and_goes_back_with_its_notice(): void
    {
        $this->actor();

        $task = $this->dispatch(
            new CreateTaskCommand(CreateTaskData::new(title: 'Fix the socket', brief: 'It drops.')),
        );

        $address = ReaderActionAddress::of(UpdateTaskCommand::class, $task->id, ['status' => TaskStatus::Started]);

        $response = $this->from("/tasks/{$task->id}")->post($address);

        $started = Task::query()->findOrFail($task->id)->asResource();

        $response->assertRedirect("/tasks/{$task->id}")->assertInertiaFlash('notice', $started->actionNotice());
        $this->assertSame(TaskStatus::Started, $started->status);
    }

    public function test_the_notice_an_action_names_comes_before_the_notice_of_the_record_it_changed(): void
    {
        $this->actor();

        $task = $this->dispatch(
            new CreateTaskCommand(CreateTaskData::new(title: 'Fix the socket', brief: 'It drops.')),
        );

        $notice = __('core.controllers.settings.update.saved');

        $address = ReaderActionAddress::of(UpdateTaskCommand::class, $task->id, [
            'status' => TaskStatus::Started,
            'notice' => $notice,
        ]);

        $this->from("/tasks/{$task->id}")->post($address)->assertInertiaFlash('notice', $notice);
    }

    public function test_an_action_that_says_nothing_shows_no_notice(): void
    {
        $this->actor();

        $task = $this->dispatch(
            new CreateTaskCommand(CreateTaskData::new(title: 'Fix the socket', brief: 'It drops.')),
        );

        $address = ReaderActionAddress::withoutRecord(UndockItemsCommand::class, ['record' => "task:{$task->id}"]);

        $this->from('/chats')
            ->post($address)
            ->assertRedirect('/chats')
            ->assertInertiaFlashMissing('notice');
    }

    public function test_a_value_the_command_refuses_comes_back_as_an_error(): void
    {
        $this->actor();

        $task = $this->dispatch(
            new CreateTaskCommand(CreateTaskData::new(title: 'Fix the socket', brief: 'It drops.')),
        );

        $this->withExceptionHandling();

        $address = ReaderActionAddress::of(UpdateTaskCommand::class, $task->id, ['status' => 'paused']);

        $this->from("/tasks/{$task->id}")->post($address)->assertSessionHasErrors('status');
    }

    public function test_a_refused_field_is_named_by_the_label_the_form_showed(): void
    {
        $this->actor();

        $this->withExceptionHandling();

        $form = [
            'title' => '',
            'brief' => '',
            'labels' => [
                'title' => 'Headline',
                'brief' => 'Story',
            ],
        ];

        $response = $this->from('/tasks')->post(ReaderActionAddress::withoutRecord(CreateTaskCommand::class), $form);

        $response->assertSessionHasErrors('title')->assertSessionDoesntHaveErrors('brief');
        $this->assertStringContainsString('Headline', $response->getSession()->get('errors')->first('title'));
    }

    public function test_a_delete_from_the_record_s_page_goes_to_its_list(): void
    {
        $this->actor();

        $task = $this->dispatch(
            new CreateTaskCommand(CreateTaskData::new(title: 'Fix the socket', brief: 'It drops.')),
        );

        $this->from("/tasks/{$task->id}")->post($this->deleteAddressOf($task->id))->assertRedirect('/tasks');

        $this->assertDatabaseCount('tasks', 0);
    }

    public function test_a_delete_from_the_list_goes_back_to_the_list_as_it_was(): void
    {
        $this->actor();

        $task = $this->dispatch(
            new CreateTaskCommand(CreateTaskData::new(title: 'Fix the socket', brief: 'It drops.')),
        );

        $this->from('/tasks?filter=open')
            ->post($this->deleteAddressOf($task->id))
            ->assertRedirect('/tasks?filter=open');
    }

    public function test_a_command_no_handler_runs_is_not_found(): void
    {
        $this->actor();
        $this->withExceptionHandling();

        $this->post('/actions/RemoveEverythingCommand')->assertNotFound();
    }

    public function test_an_action_without_a_record_takes_its_values_from_the_address(): void
    {
        $this->actor();

        $task = $this->dispatch(
            new CreateTaskCommand(CreateTaskData::new(title: 'Fix the socket', brief: 'It drops.')),
        );

        $record = "task:{$task->id}";
        $address = ReaderActionAddress::withoutRecord(CreateCommentCommand::class, ['record' => $record]);

        $this->post($address, ['text' => 'Seen.']);

        $this->assertDatabaseHas('comments', [
            'record' => $record,
            'text' => 'Seen.',
        ]);
    }

    /**
     * @param  class-string<Command>  $command
     * @param  class-string<RootModel>  $model
     * @param  array<string, string>  $values
     */
    #[DataProvider('creations')]
    public function test_a_new_record_is_made_and_the_page_comes_back_with_its_notice(
        string $command,
        string $model,
        array $values,
    ): void {
        $this->actor();

        $response = $this->from('/')->post(ReaderActionAddress::withoutRecord($command), [
            ...$values,
            'weight' => 5,
            'folder' => '/work/atlas',
        ]);

        $created = $model::query()->firstOrFail();

        $response->assertRedirect('/')->assertInertiaFlash('notice', $created->asResource()->createdNotice());

        $this->assertDatabaseHas($created->getTable(), [
            ...$values,
            'id' => $created->getKey(),
        ]);
    }

    public function test_a_new_record_that_names_its_page_opens_it(): void
    {
        $this->actor();

        $response = $this->from('/')->post(ReaderActionAddress::withoutRecord(CreatePlanCommand::class), [
            'title' => 'Ship it',
            'brief' => 'Release 6.',
        ]);

        $created = Plan::query()->firstOrFail()->asResource();

        $response->assertRedirect($created->createdAddress())->assertInertiaFlash('notice', $created->createdNotice());
    }

    /**
     * @param  class-string<Command>  $command
     * @param  class-string<RootModel>  $model
     * @param  array<string, string>  $values
     */
    #[DataProvider('creations')]
    public function test_a_new_record_without_its_values_comes_back_with_an_error_on_its_field(
        string $command,
        string $model,
        array $values,
    ): void {
        $this->actor();

        $this->withExceptionHandling();

        $this->from('/')
            ->post(ReaderActionAddress::withoutRecord($command), [])
            ->assertRedirect('/')
            ->assertSessionHasErrors(array_key_first($values));

        $this->assertSame(0, $model::query()->count());
    }

    /**
     * Every record a list page makes through the action address, with the values of its form.
     *
     * @return array<string, array{class-string<Command>, class-string<RootModel>, array<string, string>}>
     */
    public static function creations(): array
    {
        $script = "ON Journal.Agents.Hooks.PromptSubmitted AS hook\n  SEND \"Read the diff.\"\nEND";

        return [
            'rule' => [CreateRuleCommand::class, Rule::class, ['text' => 'Write plain English.']],
            'task' => [
                CreateTaskCommand::class,
                Task::class,
                [
                    'title' => 'Fix the socket',
                    'brief' => 'It drops.',
                ],
            ],
            'memory' => [CreateMemoryCommand::class, Memory::class, ['text' => 'Small steps.']],
            'skill' => [
                CreateSkillCommand::class,
                Skill::class,
                [
                    'name' => 'Rules',
                    'description' => 'Before a rule.',
                    'body' => 'Write plainly.',
                ],
            ],
            'document' => [
                CreateDocumentCommand::class,
                Document::class,
                [
                    'title' => 'Notes',
                    'abstract' => 'The setup.',
                    'body' => 'It connects.',
                ],
            ],
            'script' => [
                CreateScriptCommand::class,
                Script::class,
                [
                    'name' => 'Review',
                    'source' => $script,
                ],
            ],
            'project' => [CreateProjectCommand::class, Project::class, ['name' => 'Atlas']],
        ];
    }

    /**
     * The address a task's Delete posts to, as its list item and its reader offer it.
     */
    private function deleteAddressOf(string $taskId): string
    {
        $delete = Task::query()->findOrFail($taskId)->recordActions()->delete;

        return $delete->get()->href->get();
    }
}
