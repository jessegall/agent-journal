<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Http;

use App\Engine\Records\RecordReference;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Tasks\Http\TaskFactsSource;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Tests\Support\SeedsTasks;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(TaskFactsSource::class)]
final class TaskFactsSourceTest extends EngineTestCase
{
    use SeedsInbox;
    use SeedsTasks;

    public function test_it_gives_the_facts_of_the_tasks_that_are_there(): void
    {
        $this->actor();
        $task = $this->task();
        $type = RecordReference::to(Task::class, $task->id)->type;
        $source = $this->app->make(TaskFactsSource::class);

        $facts = $source->factsOf($type, [$task->id, '01nothing']);

        $this->assertSame([$task->id], array_keys($facts));
        $this->assertSame('Normal', $facts[$task->id]->priority->label);
    }

    public function test_it_gives_nothing_for_another_type_of_record(): void
    {
        $this->actor();
        $task = $this->task();
        $source = $this->app->make(TaskFactsSource::class);

        $this->assertSame([], $source->factsOf('notes', [$task->id]));
    }
}
