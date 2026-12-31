<?php

declare(strict_types=1);

namespace Domain\TestExtension\Tests;

use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Tasks\Commands\BlockTask\BlockTaskCommand;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Data\BlockTaskData;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Jobs\HandOutTasks;
use Domain\TestExtension\Commands\NoteWaitingTasks\NoteWaitingTasksCommand;
use Domain\TestExtension\Data\NoteWaitingTasksData;
use Domain\TestExtension\Models\Note;
use Domain\TestExtension\TestExtensionDomain;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(NoteWaitingTasksCommand::class)]
final class NoteWaitingTasksTest extends EngineTestCase
{
    use SeedsAccounts;

    /**
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate', [
            '--path' => new TestExtensionDomain()->migrations(),
            '--realpath' => true,
        ]);
    }

    public function test_the_note_of_a_task_says_its_place_in_line(): void
    {
        Queue::fake([HandOutTasks::class]);

        $agent = $this->agentActor();
        $data = CreateTaskData::new(title: 'Buy milk', project: 'none');

        $this->asActor($agent, fn (): mixed => $this->dispatch(new CreateTaskCommand($data)));
        $this->actor();
        $this->dispatch(new NoteWaitingTasksCommand(new NoteWaitingTasksData($agent->actorId())));

        $expected = __('test_extension.waiting_task', [
            'title' => 'Buy milk',
            'place' => '1',
            'why' => __('tasks.waits.no_agent'),
            'since' => '-',
            'ended' => '-',
            'waits' => '-',
        ]);

        $this->assertSame([$expected], Note::query()->pluck('title')->all());
    }

    public function test_the_note_of_a_blocked_task_lists_what_it_waits_for(): void
    {
        $this->actor();
        $agent = $this->agentActor();
        $data = CreateTaskData::new(title: 'Buy milk', holder: $agent->actorId(), project: 'none');

        $task = $this->dispatch(new CreateTaskCommand($data));
        $this->dispatch(new BlockTaskCommand($task->id, BlockTaskData::new('Stuck.')));
        $this->dispatch(new NoteWaitingTasksCommand(new NoteWaitingTasksData($agent->actorId())));

        $this->assertStringContainsString('waits user!', Note::query()->firstOrFail()->title);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function extraDomains(): array
    {
        return [TestExtensionDomain::class];
    }
}
