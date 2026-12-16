<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Records\Exceptions\RecordNumberUnknown;
use App\Engine\Records\Exceptions\RecordTypeUnknown;
use App\Engine\Records\RecordReference;
use App\Engine\Records\RecordTypeRegistry;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Models\Task;
use Domain\Tasks\TasksApi;

#[EngineTest(RecordTypeRegistry::class)]
final class RecordTypeRegistryTest extends EngineTestCase
{
    public function test_a_listed_root_is_named_by_its_word(): void
    {
        $this->actor();

        $resource = $this->domain(TasksApi::class)->create(CreateTaskData::from(['title' => 'Fix it', 'brief' => '']));
        $task = $this->domain(TasksApi::class)->findOrFail($resource->id);
        $types = $this->app->make(RecordTypeRegistry::class);

        $this->assertSame('task', $types->typeOf($task));
        $this->assertSame(Task::class, $types->classOf('task'));
        $this->assertSame("task:{$task->id}", RecordReference::of($task)->toText());
    }

    public function test_a_record_is_found_by_its_number_and_by_its_id(): void
    {
        $this->actor();

        $task = $this->domain(TasksApi::class)->create(CreateTaskData::from(['title' => 'Fix it', 'brief' => '']));
        $types = $this->app->make(RecordTypeRegistry::class);

        $this->assertSame("task:{$task->id}", $types->referenceOf("task:{$task->number}")->toText());
        $this->assertSame("task:{$task->id}", $types->referenceOf("task:{$task->id}")->toText());
    }

    public function test_a_number_nobody_has_and_a_type_without_numbers_are_refused(): void
    {
        $types = $this->app->make(RecordTypeRegistry::class);

        $this->assertThrows(fn () => $types->referenceOf('task:9999999'), RecordNumberUnknown::class);
        $this->assertThrows(fn () => $types->referenceOf('inbox:1'), RecordNumberUnknown::class);
    }

    public function test_an_unknown_word_is_refused(): void
    {
        $this->assertThrows(fn () => $this->app->make(RecordTypeRegistry::class)->classOf('nothing'), RecordTypeUnknown::class);
    }
}
