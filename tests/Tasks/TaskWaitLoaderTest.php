<?php

declare(strict_types=1);

namespace Tests\Tasks;

use Domain\Questions\Commands\CreateQuestion\CreateQuestionCommand;
use Domain\Questions\Data\CreateQuestionData;
use Domain\Tasks\Commands\BlockTask\BlockTaskCommand;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Contracts\TasksApi;
use Domain\Tasks\Data\BlockTaskData;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Support\Waits\TaskWaitLoader;
use Domain\Tasks\TaskFilters;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(TaskWaitLoader::class)]
final class TaskWaitLoaderTest extends EngineTestCase
{
    public function test_an_open_question_a_task_waits_for_needs_a_user(): void
    {
        $this->actor();
        $data = CreateQuestionData::new(title: 'Which database?', context: 'Postgres or SQLite.');
        $question = $this->dispatch(new CreateQuestionCommand($data));
        $task = $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Build it')));
        $this->dispatch(new BlockTaskCommand($task->id, BlockTaskData::new('Ask.', ["question:{$question->id}"])));

        $filters = TaskFilters::all()->only($task->id)->withWaits();
        [$wait] = $this->domain(TasksApi::class)->findMany($filters)->firstOrFail()->waits();

        $this->assertSame('question', $wait->type);
        $this->assertSame($question->id, $wait->recordId->getOrElse('-'));
        $this->assertTrue($wait->needsUser);
    }
}
