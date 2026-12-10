<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Search;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Domains\DomainRegistry;
use App\Deprecated\Search\Dtos\DiscoveryPage;
use App\Deprecated\Search\Dtos\ScopeResolution;
use App\Deprecated\Search\Dtos\SearchReader;
use App\Deprecated\Search\Enums\ScopeOutput;
use App\Deprecated\Search\Enums\SearchSurface;
use App\Deprecated\Search\Exceptions\SearchableMissing;
use App\Deprecated\Search\SearchSourceCatalogue;
use App\Deprecated\Search\SearchSourceRegistry;
use Illuminate\Container\Container;
use PHPUnit\Framework\TestCase;
use Tests\Fixtures\Domains\Searching\Logs\LogsDomain;
use Tests\Fixtures\Domains\Searching\Tasks\TasksDomain;
use Tests\Fixtures\Search\SwitchedOffDomainSource;

/**
 * A source the reader may not search, because its domain is off, reads exactly as
 * one that does not exist: in discovery, in key and label resolution and in the source lookup.
 */
final class SearchEligibilityTest extends TestCase
{
    private const string AGENT_ID = '01ARZ3NDEKTSV4RRFFQ69G5FAA';

    private const string USER_ID = '01ARZ3NDEKTSV4RRFFQ69G5FAB';

    public function test_tasks_task_is_found_by_key_and_by_label(): void
    {
        $eligibility = self::eligibility(['Logs']);
        $user = self::user();

        $byKey = $eligibility->resolve($user, 'tasks.task');
        $byLabel = $eligibility->resolve($user, '  TASKS ');

        $this->assertTrue($byKey->isResolved());
        $this->assertSame('tasks.task', $byKey->source()->qualifiedKey);
        $this->assertTrue($byLabel->isResolved());
        $this->assertSame('tasks.task', $byLabel->source()->qualifiedKey);
    }

    public function test_the_exact_key_wins_and_is_case_sensitive(): void
    {
        $resolution = self::eligibility([])->resolve(self::user(), 'Tasks.Task');

        $this->assertSame(ScopeOutput::Unknown, $resolution->output);
        $this->assertSame(['discover' => true, 'prefix' => ''], ScopeResolution::DISCOVERY_ACTION);
    }

    public function test_a_shared_label_gives_a_choice_of_eligible_keys(): void
    {
        $resolution = self::eligibility([])->resolve(self::agent(), 'Tasks');

        $this->assertSame(ScopeOutput::Ambiguous, $resolution->output);
        $this->assertSame(['logs.line', 'tasks.task'], $resolution->keys());
    }

    public function test_a_switched_off_domain_loses_its_key(): void
    {
        $eligibility = self::eligibility(['Tasks']);

        $this->assertSame(ScopeOutput::Unknown, $eligibility->resolve(self::agent(), 'tasks.task')->output);
        $this->assertSame([], $eligibility->discover(self::agent(), 'ta')->sources);

        $this->expectException(SearchableMissing::class);
        $eligibility->source(self::agent(), 'tasks.task');
    }

    public function test_discovery_pages_key_and_label_prefixes_with_a_continuation(): void
    {
        $eligibility = self::eligibility([]);

        $first = $eligibility->discover(self::agent(), 'ta', 1);
        $second = $eligibility->discover(self::agent(), $first->prefix, 1, $first->nextAfter);

        $this->assertSame(['logs.line'], array_map(fn ($source) => $source->qualifiedKey, $first->sources));
        $this->assertTrue($first->hasMore());
        $this->assertSame('ta', $second->prefix);
        $this->assertSame(['tasks.task'], array_map(fn ($source) => $source->qualifiedKey, $second->sources));
        $this->assertFalse($second->hasMore());
        $this->assertSame(10, DiscoveryPage::DEFAULT_SIZE);
    }

    /**
     * @param  list<string>  $switchedOff
     */
    private static function eligibility(array $switchedOff): SearchSourceCatalogue
    {
        $domains = DomainRegistry::from([TasksDomain::class, LogsDomain::class]);

        $search = SearchSourceRegistry::publishing($domains->searchableDeclarations());

        return new SearchSourceCatalogue(
            $search,
            new SwitchedOffDomainSource($switchedOff),
            new Container(),
        );
    }

    private static function agent(): SearchReader
    {
        return new SearchReader(ActorReference::forAgent(self::AGENT_ID), SearchSurface::AgentTool);
    }

    private static function user(): SearchReader
    {
        return new SearchReader(ActorReference::forUser(self::USER_ID), SearchSurface::Palette);
    }
}
