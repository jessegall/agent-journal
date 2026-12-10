<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Measurements;

use App\Actors\ActorReference;
use App\Mcp\Support\ToolArgumentSet;
use App\Search\Dtos\SearchOutput;
use App\Search\Dtos\SearchOwner;
use App\Search\Dtos\SearchReader;
use App\Search\Dtos\SearchRequest;
use App\Search\Enums\SearchStatus;
use App\Search\Enums\SearchSurface;
use App\Search\RecordSearch;
use App\Search\SearchDiagnosticWriter;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Support\Mcp\TaskReadResult;
use Tests\Fixtures\Search\CollectingLogger;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\Support\TestId;
use Tests\Deprecated\Support\TimeLimits\TimeLimit;
use Tests\Deprecated\TestCase;

/**
 * Measures the Tasks search over the million-task corpus, outside the ordinary suites: run it by its path. Each
 * scenario is searched cold and warm, counting calls, time to the first certified hit or to a proven miss, time
 * through the open, rows and bytes per source, and the plan of its tier query, and prints the numbers as JSON.
 */
#[TimeLimit(seconds: 1500, reason: 'It seeds a million tasks once, then measures each scenario cold and warm.')]
final class TaskSearchMeasurement extends TestCase
{
    use RefreshHookDatabase;

    private const array SCENARIOS = [
        'rare late hit' => 'zephyr audit',
        'common two-character prefix' => 're',
        'internal two-character substring' => 'ig',
        'genuine miss' => 'xylophone quartz',
        'prefix on the earliest candidate' => 'ledger r',
    ];

    private const int CALL_LIMIT = 50;

    private const string AGENT_ID = '01ARZ3NDEKTSV4RRFFQ69G5FZZ';

    public function test_measure_the_tasks_provider_on_a_million_tasks(): void
    {
        if (Task::query()->count() < SearchCorpusSeeder::TASK_COUNT) {
            $this->app->make(SearchCorpusSeeder::class)->run();
        }

        $tasks = new Task();
        $tasks->getConnection()->statement('ANALYZE '.$tasks->getTable());
        $this->journal->actAsAgentIds(TestId::of(1), TestId::of(1));
        $measurements = [];

        foreach (self::SCENARIOS as $name => $words) {
            $measurements[$name] = [
                'cold' => $this->measure($words),
                'warm' => $this->measure($words),
                'plan' => $this->planOf($words),
            ];
        }

        $direct = Task::factory()->create(['title' => 'Direct reference target']);
        $measurements['direct reference'] = ['cold' => $this->measure("task {$direct->number}")];

        echo json_encode($measurements, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR)."\n";

        $this->addToAssertionCount(1);
    }

    /**
     * @return array<string, mixed>
     */
    private function measure(string $words): array
    {
        $log = new CollectingLogger();
        $this->app->instance(SearchDiagnosticWriter::class, new SearchDiagnosticWriter($log));
        $main = $this->app->make(RecordSearch::class);
        $user = ActorReference::forUser(self::AGENT_ID);
        $owner = new SearchOwner('measure', $user, 'all', 'search', SearchSurface::Palette);
        $reader = new SearchReader($user, SearchSurface::Palette);

        $started = hrtime(true);
        $reply = $main->search($owner, $reader, SearchRequest::parse(query: $words));
        $calls = 1;

        while (self::keepsRunning($reply) && $calls < self::CALL_LIMIT) {
            $next = SearchRequest::parse(continuation: $reply->continuation);
            $reply = $main->search($owner, $reader, $next);
            $calls++;
        }

        $toReply = (hrtime(true) - $started) / 1_000_000;
        $first = $reply->directOpen ?? ($reply->hits[0] ?? null);
        $toOpen = null;

        if ($first !== null) {
            $this->app->make(TaskReadResult::class)->read($first->reference->id, ToolArgumentSet::fromPageFilters([]));
            $toOpen = (hrtime(true) - $started) / 1_000_000;
        }

        return [
            'status' => $reply->status->value,
            'calls' => $calls,
            'ms_to_first_hit_or_end' => round($toReply, 1),
            'ms_through_open' => $toOpen === null ? null : round($toOpen, 1),
            'rows_examined' => self::total($log, 'rows_examined'),
            'bytes_read' => self::total($log, 'bytes_read'),
        ];
    }

    private static function total(CollectingLogger $log, string $field): int
    {
        return (int) array_sum(array_map(fn (array $line) => $line['context'][$field] ?? 0, $log->lines));
    }

    private static function keepsRunning(SearchOutput $reply): bool
    {
        return $reply->hits === [] && $reply->directOpen === null && $reply->status->continues()
            && $reply->status !== SearchStatus::Complete;
    }

    /**
     * @return list<string>
     */
    private function planOf(string $words): array
    {
        $pattern = '%'.addcslashes($words, '%_\\').'%';
        $query = Task::query()->acrossProjects()->select(['id', 'number', 'title'])
            ->whereLike('title', $pattern)->orderBy('id')->limit(32);
        $records = $query->getConnection()->select('EXPLAIN (ANALYZE, BUFFERS) '.$query->toSql(), $query->getBindings());

        return array_map(fn (object $record): string => (string) current((array) $record), $records);
    }
}
