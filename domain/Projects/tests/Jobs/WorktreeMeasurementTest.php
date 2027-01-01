<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Jobs;

use Domain\Projects\Enums\FolderMode;
use Domain\Projects\Jobs\MeasureAgentCopy;
use Domain\Projects\Jobs\WorktreeMeasurement;
use Domain\Projects\Support\MeasuredCopies;
use Domain\Projects\Tests\Support\SeedsManyCheckouts;
use Domain\Projects\Tests\Support\SeedsNativeHosts;
use Illuminate\Cache\Events\CacheHit;
use Illuminate\Cache\Events\CacheMissed;
use Illuminate\Cache\Events\KeyWritten;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Event;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(WorktreeMeasurement::class)]
final class WorktreeMeasurementTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsManyCheckouts;
    use SeedsNativeHosts;

    public function test_an_agent_is_measured_again_after_a_day_and_an_hour_after_a_measurement_that_failed(): void
    {
        $this->actor();

        [$agent] = $this->hostWithCopy($this->readyProject(), $this->agentsDocker(), FolderMode::Worktree);

        Bus::fake([MeasureAgentCopy::class]);

        $this->runJob();
        $this->runJob();

        Bus::assertDispatchedTimes(MeasureAgentCopy::class, 1);

        $this->travel(61)->minutes();
        $this->runJob();

        Bus::assertDispatchedTimes(MeasureAgentCopy::class, 2);

        $this->app->make(MeasuredCopies::class)->record($agent->actorId, 4096);

        $this->travel(23)->hours();
        $this->runJob();

        Bus::assertDispatchedTimes(MeasureAgentCopy::class, 2);

        $this->travel(2)->hours();
        $this->runJob();

        Bus::assertDispatchedTimes(MeasureAgentCopy::class, 3);
    }

    public function test_a_separate_copy_is_not_measured(): void
    {
        $this->actor();

        $this->hostWithCopy($this->readyProject(), $this->agentsDocker(), FolderMode::SeparateCopy);

        Bus::fake([MeasureAgentCopy::class]);

        $this->runJob();

        Bus::assertNotDispatched(MeasureAgentCopy::class);
    }

    #[WritesRecords('more copies than a test has time to make')]
    public function test_a_round_costs_the_same_with_a_thousand_fresh_copies_as_with_none(): void
    {
        $this->actor();

        [$agent, $checkout] = $this->hostWithCopy($this->readyProject(), $this->agentsDocker(), FolderMode::Worktree);
        $measured = $this->app->make(MeasuredCopies::class);
        $measured->noteQueued($agent->actorId);

        Bus::fake([MeasureAgentCopy::class]);

        $this->copiesOf($checkout, 5);
        $alone = $this->costOfARound();

        foreach ($this->copiesOf($checkout, 1000) as $actorId) {
            $measured->noteQueued($actorId);
        }

        $this->copiesOf($checkout, 5);
        $crowded = $this->costOfARound();

        $this->assertSame($alone, $crowded);
        $this->assertSame([0, 5], [$crowded['cache calls'], $crowded['jobs']]);
    }

    /**
     * What one round costs: its queries on the checkouts, its calls to the cache and the jobs it queues.
     *
     * @return array{queries: int, 'cache calls': int, jobs: int}
     */
    private function costOfARound(): array
    {
        $cacheCalls = 0;
        $jobs = Bus::dispatched(MeasureAgentCopy::class)->count();

        Event::listen([CacheHit::class, CacheMissed::class, KeyWritten::class], static function () use (&$cacheCalls): void {
            $cacheCalls++;
        });

        $queries = $this->queriesOn('project_checkouts', $this->runJob(...));

        Event::forget(CacheHit::class);
        Event::forget(CacheMissed::class);
        Event::forget(KeyWritten::class);

        return [
            'queries' => count($queries),
            'cache calls' => $cacheCalls,
            'jobs' => Bus::dispatched(MeasureAgentCopy::class)->count() - $jobs,
        ];
    }

    private function runJob(): void
    {
        $this->app->call([new WorktreeMeasurement(), 'handle']);
    }
}
