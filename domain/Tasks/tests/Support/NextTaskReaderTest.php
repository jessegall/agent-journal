<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Support;

use App\Engine\Actors\AllowedSenderFilter;
use App\Engine\Domains\ClassSelection;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\JournalClass;
use App\Engine\Settings\Contracts\Settings;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Projects\Contracts\WorkingProjectReader;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Contracts\TaskStartGuard;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Support\CheaperAgentReader;
use Domain\Tasks\Support\NextTaskReader;
use Domain\Tasks\Support\TaskPriorityReader;
use Domain\Tasks\Support\TaskStartHolds;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(NextTaskReader::class)]
final class NextTaskReaderTest extends EngineTestCase
{
    use CountsDatabaseQueries;

    public function test_a_free_task_beyond_500_held_tasks_is_found_in_bounded_reads(): void
    {
        $actor = $this->actor();
        $actorId = $actor->actorId();
        $data = CreateTaskData::new(title: 'Task 1', holder: $actorId);
        $template = $this->dispatch(new CreateTaskCommand($data));
        $ids = $this->fillTasksFrom($template->id);
        $held = array_slice($ids, 0, 500);

        $guard = $this->createMock(TaskStartGuard::class);
        $guard->expects($this->exactly(2))->method('heldIds')->willReturnCallback(
            static fn (array $part): array => array_values(array_intersect($part, $held)),
        );
        $this->app->instance(TaskStartGuard::class, $guard);

        $extension = new JournalClass(TaskStartGuard::class, JournalClass::ENGINE);
        $journal = $this->createStub(Journal::class);
        $journal->method('extensions')->willReturn(new ClassSelection([$extension]));
        $reader = new NextTaskReader(
            $this->app->make(WorkingProjectReader::class),
            new TaskStartHolds($journal),
            $this->app->make(TaskPriorityReader::class),
            $journal,
            $this->app->make(AgentsApi::class),
            $this->app->make(AllowedSenderFilter::class),
            $this->app->make(Settings::class),
            $this->app->make(CheaperAgentReader::class),
        );

        $queries = $this->queriesOn('tasks', function () use ($reader, $actorId, $ids): void {
            $this->assertSame($ids[500], $reader->openTaskOf($actorId)->get()->task->id);
        });

        $this->assertCount(5, $queries);
    }

    /**
     * The ids of 501 open tasks assigned to the same holder in order.
     *
     * @param  string  $templateId
     * @return list<string>
     */
    #[WritesRecords('more open tasks than commands make in one test')]
    private function fillTasksFrom(string $templateId): array
    {
        $template = (array) DB::table('tasks')->where('id', $templateId)->first();
        $ids = [$templateId];
        $rows = [];

        foreach (range(1, 500) as $offset) {
            $id = (string) Str::ulid();
            $ids[] = $id;
            $rows[] = array_replace($template, [
                'id' => $id,
                'number' => $template['number'] + $offset,
            ]);
        }

        DB::table('tasks')->insert($rows);

        return $ids;
    }
}
