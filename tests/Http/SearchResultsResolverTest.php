<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Options\Some;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Http\AppContext\Resolvers\SearchResultsResolver;
use Domain\Rules\RulesApi;
use Domain\Tasks\TasksApi;
use Inertia\Testing\AssertableInertia;

#[Tests(SearchResultsResolver::class)]
final class SearchResultsResolverTest extends EngineTestCase
{
    public function test_a_partial_reload_finds_records_of_every_domain_with_their_addresses(): void
    {
        $actor = $this->actor();

        $task = $this->domain(TasksApi::class)->create(title: 'Fix the socket', brief: new Some(''));

        $this->domain(RulesApi::class)->create(text: 'Close every socket you open.');
        $this->domain(TasksApi::class)->create(title: 'Write the docs', brief: new Some(''));

        $this->get('/tasks?search=socket')->assertInertia(fn (AssertableInertia $page) => $page
            ->missing('searchResults')
            ->reloadOnly('searchResults', fn (AssertableInertia $reload) => $reload
                ->has('searchResults', 2)
                ->where('searchResults.0.key', "task:{$task->id}")
                ->where('searchResults.0.address', route('tasks.show', $task->id))
                ->where('searchResults.0.contextMenu.mark', "record/task:{$task->id}")
                ->where('searchResults.1.line', 'proposed')));
    }

    public function test_no_words_find_nothing(): void
    {
        $this->actor();

        $this->get('/tasks')->assertInertia(fn (AssertableInertia $page) => $page
            ->reloadOnly('searchResults', fn (AssertableInertia $reload) => $reload->has('searchResults', 0)));
    }
}
