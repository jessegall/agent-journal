<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Http\AppContext\Resolvers\SearchResultsResolver;
use Domain\Rules\Data\CreateRuleData;
use Domain\Rules\RulesApi;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\TasksApi;
use Inertia\Testing\AssertableInertia;

#[Tests(SearchResultsResolver::class)]
final class SearchResultsResolverTest extends EngineTestCase
{
    public function test_a_partial_reload_finds_records_of_every_domain_with_their_addresses(): void
    {
        $actor = $this->actor();
        $task = $this->domain(TasksApi::class)->create(new CreateTaskData('Fix the socket', ''));

        $this->domain(RulesApi::class)->create(new CreateRuleData('Close every socket you open.'));
        $this->domain(TasksApi::class)->create(new CreateTaskData('Write the docs', ''));

        $this->get('/tasks?search=socket')->assertInertia(fn (AssertableInertia $page) => $page
            ->missing('searchResults')
            ->reloadOnly('searchResults', fn (AssertableInertia $reload) => $reload
                ->has('searchResults', 2)
                ->where('searchResults.0.key', "task:{$task->id}")
                ->where('searchResults.0.address', route('tasks.show', $task->id))
                ->where('searchResults.0.contextMenu', "record/task:{$task->id}")
                ->where('searchResults.1.line', 'proposed')));
    }

    public function test_no_words_find_nothing(): void
    {
        $this->actor();

        $this->get('/tasks')->assertInertia(fn (AssertableInertia $page) => $page
            ->reloadOnly('searchResults', fn (AssertableInertia $reload) => $reload->has('searchResults', 0)));
    }
}
