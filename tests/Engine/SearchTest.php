<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Search\ModelSearch;
use App\Engine\Search\Search;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Rules\Commands\CreateRule\CreateRuleCommand;
use Domain\Rules\Data\CreateRuleData;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Contracts\TasksApi;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Models\Task;

#[EngineTest(Search::class)]
final class SearchTest extends EngineTestCase
{
    public function test_words_are_found_across_domains(): void
    {
        $actor = $this->actor();

        $task = $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Fix the socket', brief: '')));

        $rule = $this->dispatch(new CreateRuleCommand(CreateRuleData::new(text: 'Close every socket you open.')));

        $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Write the docs', brief: '')));

        $hits = $this->app->make(Search::class)->find('SOCKET');
        $records = array_map(static fn ($hit) => $hit->record->toText(), $hits);

        $this->assertEqualsCanonicalizing(["task:{$task->id}", "rule:{$rule->id}"], $records);
    }

    public function test_blank_words_find_nothing_and_the_limit_holds(): void
    {
        $actor = $this->actor();
        $tasks = $this->domain(TasksApi::class);

        $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Socket one', brief: '')));
        $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Socket two', brief: '')));

        $search = $this->app->make(Search::class);

        $this->assertSame([], $search->find('   '));
        $this->assertCount(1, $search->find('socket', 1));
    }

    public function test_a_record_says_itself_how_it_shows(): void
    {
        $this->actor();

        $task = $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Fix the socket', brief: '')));
        $record = Task::query()->findOrFail($task->id);

        $this->assertEquals([$record->searchHit()], new ModelSearch(Task::class)->search('socket', 5));
    }
}
