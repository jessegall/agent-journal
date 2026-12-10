<?php

declare(strict_types=1);

namespace EngineTests;

use App\Engine\Search\Search;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Rules\Data\CreateRuleData;
use Domain\Rules\RulesDomain;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\TasksDomain;

#[EngineTest(Search::class)]
final class SearchTest extends EngineTestCase
{
    public function test_words_are_found_across_domains(): void
    {
        $actor = $this->actor();
        $task = $this->domain(TasksDomain::class)->create($actor, new CreateTaskData('Fix the socket', ''));
        $rule = $this->domain(RulesDomain::class)->create($actor, new CreateRuleData('Close every socket you open.'));
        $this->domain(TasksDomain::class)->create($actor, new CreateTaskData('Write the docs', ''));

        $hits = $this->app->make(Search::class)->find('SOCKET');
        $records = array_map(static fn ($hit) => $hit->record->toText(), $hits);

        $this->assertEqualsCanonicalizing(["task:{$task->id}", "rule:{$rule->id}"], $records);
    }

    public function test_blank_words_find_nothing_and_the_limit_holds(): void
    {
        $actor = $this->actor();
        $tasks = $this->domain(TasksDomain::class);
        $tasks->create($actor, new CreateTaskData('Socket one', ''));
        $tasks->create($actor, new CreateTaskData('Socket two', ''));
        $search = $this->app->make(Search::class);

        $this->assertSame([], $search->find('   '));
        $this->assertCount(1, $search->find('socket', 1));
    }
}
