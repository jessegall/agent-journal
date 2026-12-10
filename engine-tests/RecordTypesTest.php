<?php

declare(strict_types=1);

namespace EngineTests;

use App\Engine\Records\Exceptions\RecordTypeUnknown;
use App\Engine\Records\RecordReference;
use App\Engine\Records\RecordTypes;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Models\Task;
use Domain\Tasks\TasksDomain;

#[EngineTest(RecordTypes::class)]
final class RecordTypesTest extends EngineTestCase
{
    public function test_a_listed_root_is_named_by_its_word(): void
    {
        $resource = $this->domain(TasksDomain::class)->create($this->actor(), new CreateTaskData('Fix it', ''));
        $task = $this->domain(TasksDomain::class)->findOrFail($resource->id);
        $types = $this->app->make(RecordTypes::class);

        $this->assertSame('task', $types->typeOf($task));
        $this->assertSame(Task::class, $types->classOf('task'));
        $this->assertSame("task:{$task->id}", RecordReference::of($task)->toText());
    }

    public function test_an_unknown_word_is_refused(): void
    {
        $this->assertThrows(fn () => $this->app->make(RecordTypes::class)->classOf('nothing'), RecordTypeUnknown::class);
    }
}
