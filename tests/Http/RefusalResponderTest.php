<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Http\Actions\ReaderActionAddress;
use App\Http\Responses\RefusalResponder;
use App\Mcp\JournalServer;
use Domain\Scripts\Language\Grammar\ScriptParser;
use Domain\Scripts\Language\ScriptValidator;
use Domain\Scripts\Mcp\Tools\CreateScriptTool;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Exceptions\TaskRefused;
use Domain\Tasks\Mcp\Tools\CreateTaskTool;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RefusalResponder::class)]
final class RefusalResponderTest extends EngineTestCase
{
    /**
     * A script that does not read: a trigger without its name.
     */
    private const array BROKEN_SCRIPT = [
        'name' => 'Review',
        'source' => 'ON',
    ];

    public function test_a_refusal_with_a_field_shows_under_it(): void
    {
        $this->actor();

        $this->withExceptionHandling();

        $this->from('/scripts')->post(route('scripts.create'), self::BROKEN_SCRIPT)
            ->assertRedirect('/scripts')
            ->assertSessionHasErrors(['source' => $this->syntaxError()]);
    }

    public function test_a_refusal_without_a_field_comes_back_for_the_whole_form(): void
    {
        $this->actor();

        $task = $this->dispatch(
            new CreateTaskCommand(CreateTaskData::new(title: 'Fix the socket', brief: 'It drops.')),
        );

        $this->post(ReaderActionAddress::of(UpdateTaskCommand::class, $task->id, ['status' => TaskStatus::Cancelled]));

        $this->withExceptionHandling();

        $address = ReaderActionAddress::of(UpdateTaskCommand::class, $task->id, ['status' => TaskStatus::Completed]);
        $refused = TaskRefused::ended($task->number, TaskStatus::Completed->value);

        $this->from('/tasks')->post($address)
            ->assertRedirect('/tasks')
            ->assertSessionHasErrors(['form' => $refused->getMessage()]);
    }

    public function test_a_driver_reads_the_refusal_as_text(): void
    {
        $this->actor();

        $task = $this->dispatch(
            new CreateTaskCommand(CreateTaskData::new(title: 'Fix the socket', brief: 'It drops.')),
        );

        $this->post(ReaderActionAddress::of(UpdateTaskCommand::class, $task->id, ['status' => TaskStatus::Cancelled]));

        $this->withExceptionHandling();

        $address = ReaderActionAddress::of(UpdateTaskCommand::class, $task->id, ['status' => TaskStatus::Completed]);
        $refused = TaskRefused::ended($task->number, TaskStatus::Completed->value);

        $this->withToken('a-token')->post($address)
            ->assertForbidden()
            ->assertContent($refused->getMessage());
    }

    public function test_only_an_agent_reads_the_next_step_that_names_a_tool(): void
    {
        $this->actor();

        $task = [
            'title' => 'Fix the socket',
            'brief' => 'It drops.',
            'project' => '01JZZZZZZZZZZZZZZZZZZZZZZZ',
        ];
        $refused = TaskRefused::projectGone();

        $this->assertStringNotContainsString('projects_index', $refused->getMessage());

        JournalServer::tool(CreateTaskTool::class, $task)
            ->assertHasErrors([$refused->getMessage().' '.__('tasks.prompts.refused.project_gone')]);
    }

    public function test_an_agent_reads_the_refusal_from_its_tool(): void
    {
        $this->actor();

        config(['app.debug' => false]);

        JournalServer::tool(CreateScriptTool::class, self::BROKEN_SCRIPT)
            ->assertHasErrors([$this->syntaxError()]);
    }

    /**
     * What is wrong with the broken script, as the language says it.
     */
    private function syntaxError(): string
    {
        $problems = ScriptValidator::problemsOf(ScriptParser::parse(self::BROKEN_SCRIPT['source']));

        if ($problems === []) {
            $this->fail('The script reads.');
        }

        return $problems[0]->getMessage();
    }
}
