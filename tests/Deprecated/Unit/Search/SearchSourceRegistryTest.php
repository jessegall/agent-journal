<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Search;

use App\Deprecated\Domains\DomainRegistry;
use App\Engine\Pages\Enums\Icon;
use App\Deprecated\Search\Dtos\RefreshCandidateQuery;
use App\Deprecated\Search\Dtos\SearchBatch;
use App\Deprecated\Search\Dtos\SearchQuery;
use App\Deprecated\Search\Exceptions\SearchableInvalid;
use App\Deprecated\Search\SearchSourceRegistry;
use App\Deprecated\Support\SearchSource;
use PHPUnit\Framework\TestCase;
use Tests\Fixtures\Domains\Searching\Tasks\TasksDomain;
use Tests\Fixtures\Domains\Tasks\TasksDomain as PlainTasksDomain;
use Tests\Fixtures\Search\OpenSearchAccess;

/**
 * The registry qualifies each local key with its lower-case owner and refuses a publication it cannot serve whole,
 * keeping the catalogue it had.
 */
final class SearchSourceRegistryTest extends TestCase
{
    public function test_a_domain_declaring_task_publishes_tasks_task(): void
    {
        $domains = DomainRegistry::from([TasksDomain::class]);

        $registry = SearchSourceRegistry::publishing($domains->searchableDeclarations());

        $this->assertTrue($registry->has('tasks.task'));
        $this->assertSame('Tasks', $registry->get('tasks.task')->owner);
        $this->assertStringStartsWith($registry->get('tasks.task')->label(), $registry->get('tasks.task')->display());
        $this->assertStringContainsString('tasks.task', $registry->get('tasks.task')->display());
    }

    public function test_a_source_shows_in_the_filter_menu_with_the_icon_of_its_type(): void
    {
        $domains = DomainRegistry::from([TasksDomain::class]);

        $registry = SearchSourceRegistry::publishing($domains->searchableDeclarations());

        $this->assertSame(Icon::Tasks, $registry->get('tasks.task')->searchable->icon);
    }

    public function test_a_domain_without_search_sources_contributes_nothing(): void
    {
        $domains = DomainRegistry::from([PlainTasksDomain::class]);

        $registry = SearchSourceRegistry::publishing($domains->searchableDeclarations());

        $this->assertSame([], $registry->all());
    }

    public function test_a_dotted_local_key_is_refused(): void
    {
        $this->expectException(SearchableInvalid::class);

        self::searchable('tasks.task', 'Tasks');
    }

    public function test_a_local_key_over_48_bytes_is_refused(): void
    {
        $this->expectException(SearchableInvalid::class);

        self::searchable('t'.str_repeat('a', 48), 'Tasks');
    }

    public function test_a_label_blank_after_trimming_is_refused(): void
    {
        $this->expectException(SearchableInvalid::class);

        self::searchable('task', "  \t ");
    }

    public function test_a_label_that_folds_to_a_qualified_key_is_refused(): void
    {
        $this->expectException(SearchableInvalid::class);
        $this->expectExceptionMessage(SearchableInvalid::forQualifiedLabel('tasks.task', 'Plans.Plan')->getMessage());

        SearchSourceRegistry::publishing(['Tasks' => [self::searchable('task', 'Plans.Plan')]]);
    }

    public function test_a_qualified_key_over_64_bytes_is_refused(): void
    {
        $this->expectException(SearchableInvalid::class);

        SearchSourceRegistry::publishing([str_repeat('o', 20) => [self::searchable(str_repeat('k', 44), 'Long')]]);
    }

    public function test_a_duplicate_qualified_key_names_both_owners_and_keeps_the_old_catalogue(): void
    {
        $registry = SearchSourceRegistry::publishing(['Tasks' => [self::searchable('task', 'Tasks')]]);

        try {
            $registry->publish([
                'Tasks' => [self::searchable('task', 'Tasks')],
                'TASKS' => [self::searchable('task', 'Other tasks')],
            ]);
            $this->fail('A duplicate qualified key was published.');
        } catch (SearchableInvalid $refusal) {
            $this->assertSame(SearchableInvalid::forDuplicate('tasks.task', 'Tasks', 'TASKS')->getMessage(), $refusal->getMessage());
        }

        $this->assertSame(['tasks.task'], array_map(fn ($source) => $source->qualifiedKey, $registry->all()));
        $this->assertSame('Tasks', $registry->get('tasks.task')->label());
    }

    public function test_all_lists_sources_in_binary_key_order(): void
    {
        $registry = SearchSourceRegistry::publishing([
            'Tasks' => [self::searchable('task', 'Tasks'), self::searchable('task_log', 'Task log lines')],
            'Plans' => [self::searchable('plan', 'Plans')],
        ]);

        $actual = array_map(fn ($source) => $source->qualifiedKey, $registry->all());
        $this->assertSame(
            ['plans.plan', 'tasks.task', 'tasks.task_log'],
            $actual,
        );
    }

    private static function searchable(string $key, string $label): SearchSource
    {
        return SearchSource::make(
            $key,
            $label,
            Icon::Tasks,
            OpenSearchAccess::class,
            fn (SearchQuery|RefreshCandidateQuery $query): SearchBatch => SearchBatch::exhausted('1', []),
        );
    }
}
