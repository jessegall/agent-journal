<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Pages;

use App\Engine\Records\RecordReference;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Tasks\Commands\AssignTask\AssignTaskCommand;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\CreateTaskLog\CreateTaskLogCommand;
use Domain\Tasks\Data\AssignTaskData;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\CreateTaskLogData;
use Domain\Tasks\Http\StartedAgentTaskSource;
use Domain\Tasks\Models\Task;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(StartedAgentTaskSource::class)]
final class StartedAgentTaskSourceTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_it_gives_the_tasks_an_agent_has_or_logged_on_and_only_its_own_lines(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $other = $this->agentActor();
        $create = static fn (string $title): CreateTaskCommand => new CreateTaskCommand(
            CreateTaskData::new(title: $title),
        );
        $log = static fn (string $taskId, string $text): CreateTaskLogCommand => new CreateTaskLogCommand(
            $taskId,
            CreateTaskLogData::new(text: $text),
        );

        $own = $this->asActor($agent, fn () => $this->dispatch($create('Fix the socket')));
        $passedOn = $this->asActor($agent, fn () => $this->dispatch($create('Write the docs')));

        $this->asActor($agent, fn () => $this->dispatch($log($own->id, 'Halfway.')));
        $this->asActor($agent, fn () => $this->dispatch($log($passedOn->id, 'Wrote the first part.')));

        $giving = new AssignTaskCommand($passedOn->id, AssignTaskData::new($other->actorId()));
        $this->asActor($agent, fn () => $this->dispatch($giving));

        $this->asActor($other, fn () => $this->dispatch($log($passedOn->id, 'Wrote the rest.')));
        $this->asActor($other, fn () => $this->dispatch($create('Rename the shop')));

        $source = $this->app->make(StartedAgentTaskSource::class);
        $lines = $source->logOf($agent->actorId());

        $this->assertEqualsCanonicalizing([$own->id, $passedOn->id], $source->recordIdsOf($agent->actorId()));
        $this->assertSame(['Wrote the first part.', 'Halfway.'], array_column($lines, 'text'));
        $this->assertEquals(RecordReference::to(Task::class, $passedOn->id), $lines[0]->record);
    }
}
