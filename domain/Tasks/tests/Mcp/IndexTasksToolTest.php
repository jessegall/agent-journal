<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Mcp;

use App\Engine\Actors\Contracts\Actor;
use App\Mcp\JournalServer;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Contracts\TasksApi;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Mcp\Tools\IndexTasksTool;
use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(IndexTasksTool::class)]
final class IndexTasksToolTest extends EngineTestCase
{
    use SeedsAssignments;

    public function test_an_agent_lists_its_own_tasks_with_its_children_those_of_its_children_or_all_others_and_reads_any(): void
    {
        $user = $this->actor();
        [$parent, $child] = $this->assignedFamily();

        foreach (['Of the user' => $user, 'Of the parent' => $parent, 'Of the child' => $child] as $title => $actor) {
            $command = new CreateTaskCommand(CreateTaskData::new(title: $title, brief: 'Do it.'));
            $numbers[] = $this->asActor($actor, fn (): int => $this->dispatch($command)->number);
        }

        $this->asActor($parent, fn () => JournalServer::tool(IndexTasksTool::class, []))
            ->assertHasNoErrors()
            ->assertSee(['Of the parent', 'Of the child'])
            ->assertDontSee('Of the user');
        $this->assertListed($parent, ['owner' => 'subagents'], 'Of the child');
        $this->assertListed($parent, ['owner' => 'other'], 'Of the user');
        $this->assertListed($child, ['owner' => 'subagents'], '"total":0');
        $this->assertListed($child, ['number' => $numbers[0]], 'Of the user');
    }

    /**
     * Refuses a list of the agent that holds anything but the one text.
     *
     * @param  Actor  $agent
     * @param  array<string, mixed>  $arguments
     * @param  string  $text
     */
    private function assertListed(Actor $agent, array $arguments, string $text): void
    {
        $response = $this->asActor($agent, fn () => JournalServer::tool(IndexTasksTool::class, $arguments));

        $others = array_diff(['Of the user', 'Of the parent', 'Of the child'], [$text]);

        $response->assertHasNoErrors()->assertSee($text)->assertDontSee(array_values($others));
    }

    public function test_the_tasks_come_a_page_at_a_time_newest_first_with_the_total(): void
    {
        $this->actor();

        foreach (['First', 'Second', 'Third'] as $title) {
            $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: $title, brief: 'Do it.')));
        }

        JournalServer::tool(IndexTasksTool::class, [
            'page' => 2,
            'page_size' => 2,
        ])
            ->assertHasNoErrors()
            ->assertSee(['"title":"First"', '"page":2', '"pageSize":2', '"total":3'])
            ->assertDontSee('"title":"Third"');
    }

    public function test_a_task_asked_for_by_its_number_comes_with_its_brief(): void
    {
        $this->actor();

        $task = $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Fix it', brief: 'It drops.')));

        JournalServer::tool(IndexTasksTool::class, [])->assertDontSee('It drops.');
        JournalServer::tool(IndexTasksTool::class, ['number' => $task->number])->assertSee('"brief":"It drops."');
    }

    public function test_projects_for_the_tasks_on_a_page_are_fetched_together(): void
    {
        $this->actor();

        foreach (['Website', 'Archive', 'Inbox'] as $name) {
            $project = $this->dispatch(new CreateProjectCommand(CreateProjectData::new($name)));
            $data = CreateTaskData::new(title: "Work on {$name}", project: $project->id);

            $this->dispatch(new CreateTaskCommand($data));
        }

        DB::enableQueryLog();

        JournalServer::tool(IndexTasksTool::class, [])->assertHasNoErrors()
            ->assertSee(['"project":"Website"', '"project":"Archive"', '"project":"Inbox"']);

        $projectReads = array_filter(
            DB::getQueryLog(),
            static fn (array $query): bool => str_starts_with(
                $query['query'],
                'select "id", "name", "short_name" from "projects"',
            ),
        );

        $this->assertCount(1, $projectReads);
    }

    public function test_the_done_filter_lists_only_the_tasks_that_ended(): void
    {
        $this->actor();

        $tasks = $this->domain(TasksApi::class);
        $done = $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Finished', brief: 'Done.')));

        $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Open', brief: 'Not yet.')));

        $this->dispatch(
            new UpdateTaskCommand($done->id, UpdateTaskData::new(status: TaskStatus::Completed, outcome: 'Done.')),
        );

        JournalServer::tool(IndexTasksTool::class, ['filter' => 'done'])
            ->assertSee(['"title":"Finished"', '"total":1'])
            ->assertDontSee('"title":"Open"');
    }
}
