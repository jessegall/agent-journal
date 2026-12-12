<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Records\Exceptions\RecordTypeUnknown;
use App\Engine\Records\RecordReference;
use App\Engine\Records\RecordTypeRegistry;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Models\Task;
use Domain\Tasks\TasksStore;

#[EngineTest(RecordTypeRegistry::class)]
final class RecordTypeRegistryTest extends EngineTestCase
{
    public function test_a_listed_root_is_named_by_its_word(): void
    {
        $this->actor();
        $resource = $this->domain(TasksStore::class)->create(new CreateTaskData('Fix it', ''));
        $task = $this->domain(TasksStore::class)->findOrFail($resource->id);
        $types = $this->app->make(RecordTypeRegistry::class);

        $this->assertSame('task', $types->typeOf($task));
        $this->assertSame(Task::class, $types->classOf('task'));
        $this->assertSame("task:{$task->id}", RecordReference::of($task)->toText());
    }

    public function test_an_unknown_word_is_refused(): void
    {
        $this->assertThrows(fn () => $this->app->make(RecordTypeRegistry::class)->classOf('nothing'), RecordTypeUnknown::class);
    }
}
