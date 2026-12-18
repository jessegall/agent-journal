<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Options\Some;
use App\Engine\Search\Search;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Rules\RulesApi;
use Domain\Tasks\TasksApi;

#[EngineTest(Search::class)]
final class SearchTest extends EngineTestCase
{
    public function test_words_are_found_across_domains(): void
    {
        $actor = $this->actor();

        $task = $this->domain(TasksApi::class)->create(title: 'Fix the socket', brief: new Some(''));

        $rule = $this->domain(RulesApi::class)->create(text: 'Close every socket you open.');

        $this->domain(TasksApi::class)->create(title: 'Write the docs', brief: new Some(''));

        $hits = $this->app->make(Search::class)->find('SOCKET');
        $records = array_map(static fn ($hit) => $hit->record->toText(), $hits);

        $this->assertEqualsCanonicalizing(["task:{$task->id}", "rule:{$rule->id}"], $records);
    }

    public function test_blank_words_find_nothing_and_the_limit_holds(): void
    {
        $actor = $this->actor();
        $tasks = $this->domain(TasksApi::class);

        $tasks->create(title: 'Socket one', brief: new Some(''));
        $tasks->create(title: 'Socket two', brief: new Some(''));

        $search = $this->app->make(Search::class);

        $this->assertSame([], $search->find('   '));
        $this->assertCount(1, $search->find('socket', 1));
    }
}
