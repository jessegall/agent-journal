<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Jobs;

use Domain\Toolkits\Commands\ImportToolkitCatalogue\ImportToolkitCatalogueCommand;
use Domain\Toolkits\Jobs\ObserveToolkitTarget;
use Domain\Toolkits\Jobs\RequestLiveImageBuilds;
use Domain\Toolkits\Jobs\RunToolkitBuild;
use Domain\Toolkits\Tests\Support\RequestsToolkitBuilds;
use Domain\Toolkits\Tests\Support\SeedsToolkitImages;
use Domain\Toolkits\Tests\Support\WorksToolkitAttempts;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(RequestLiveImageBuilds::class)]
final class RequestLiveImageBuildsTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use RequestsToolkitBuilds;
    use SeedsToolkitImages;
    use WorksToolkitAttempts;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();
        $this->useDockerStandIn();

        Queue::fake([ObserveToolkitTarget::class, RequestLiveImageBuilds::class, RunToolkitBuild::class]);

        $this->dispatch(new ImportToolkitCatalogueCommand());

        $this->observeTarget('claude');
        $this->observeTarget('codex');
    }

    public function test_every_image_agents_start_on_is_requested_for_the_driver_whose_image_changed(): void
    {
        $image = $this->createImage('Search', ['search']);

        $this->buildImage($image);
        $this->passBuild($this->buildsOfImage($image)->first());
        $this->createImage('Never built', ['json-and-yaml']);

        Cache::forget('toolkits.targets.claude');

        $this->requestBuilds();

        Queue::assertPushed(ObserveToolkitTarget::class, 1);

        Queue::assertPushed(
            ObserveToolkitTarget::class,
            static fn (ObserveToolkitTarget $job): bool => $job->pins === ['search@1'] && $job->providerKey === 'claude',
        );
    }

    public function test_nothing_is_requested_while_the_toolkits_stand_on_the_present_images(): void
    {
        $image = $this->createImage('Search', ['search']);

        $this->buildImage($image);
        $this->passBuild($this->buildsOfImage($image)->first());

        $this->requestBuilds();

        Queue::assertNotPushed(ObserveToolkitTarget::class);
    }

    public function test_each_live_image_is_requested_for_every_driver_with_a_changed_image(): void
    {
        $image = $this->createImage('Search', ['search']);
        $this->buildImage($image);
        $this->passBuild($this->buildsOfImage($image)->first());

        Cache::forget('toolkits.targets.claude');
        Cache::forget('toolkits.targets.codex');

        // Read once, however many drivers there are.
        $this->assertCount(1, $this->queriesOn('toolkit_images', $this->requestBuilds(...)));

        Queue::assertPushed(ObserveToolkitTarget::class, 2);
        Queue::assertPushed(
            ObserveToolkitTarget::class,
            static fn (ObserveToolkitTarget $job): bool => $job->pins === ['search@1'] && $job->providerKey === 'claude',
        );
        Queue::assertPushed(
            ObserveToolkitTarget::class,
            static fn (ObserveToolkitTarget $job): bool => $job->pins === ['search@1'] && $job->providerKey === 'codex',
        );
    }

    private function requestBuilds(): void
    {
        $this->app->call([new RequestLiveImageBuilds(), 'handle']);
    }
}
