<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Jobs;

use App\Engine\Domains\OpenConnections;
use App\Engine\Domains\RunningWorkReader;
use App\Engine\Drivers\Contracts\ProviderImageDescriber;
use App\Engine\Options\Some;
use Domain\Toolkits\Catalogue\InstalledCatalogueReader;
use Domain\Toolkits\Commands\ChooseAgentImage\ChooseAgentImageCommand;
use Domain\Toolkits\Commands\ClaimToolkitBuild\ClaimToolkitBuildCommand;
use Domain\Toolkits\Commands\ImportToolkitCatalogue\ImportToolkitCatalogueCommand;
use Domain\Toolkits\Dto\BuildWorker;
use Domain\Toolkits\Enums\BuildStatus;
use Domain\Toolkits\Jobs\RequestLiveImageBuilds;
use Domain\Toolkits\Jobs\RunToolkitBuild;
use Domain\Toolkits\Jobs\SealToolkitImage;
use Domain\Toolkits\Jobs\ToolkitBuildRecovery;
use Domain\Toolkits\Models\ToolkitBuild;
use Domain\Toolkits\Tests\Support\CutsOffBuilds;
use Domain\Toolkits\Tests\Support\RequestsToolkitBuilds;
use Domain\Toolkits\Tests\Support\SeedsToolkitImages;
use Domain\Toolkits\Tests\Support\UnsealsBuilds;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Drivers\RenewedBaseDescriber;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ToolkitBuildRecovery::class)]
final class ToolkitBuildRecoveryTest extends EngineTestCase
{
    use CutsOffBuilds;
    use RequestsToolkitBuilds;
    use SeedsToolkitImages;
    use UnsealsBuilds;

    private ToolkitBuild $build;

    /**
     * @var list<string>
     */
    private array $earlierBuildIds = [];

    /**
     * @return void
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();
        $this->useDockerStandIn();
        $this->holdBuilds();
        $this->dispatch(new ImportToolkitCatalogueCommand());

        $this->observeTarget('claude');

        $this->requestBuild(['search@1']);

        $this->build = $this->buildsOf(['search@1'])->sole();
    }

    public function test_an_image_without_a_seal_is_queued_for_one_and_not_again_the_next_minute(): void
    {
        $image = $this->createImage('Search', ['search']);
        $this->buildImage($image);
        $this->passBuild($this->build);
        $this->unsealBuilds();
        Queue::fake([RunToolkitBuild::class, SealToolkitImage::class, RequestLiveImageBuilds::class]);

        $this->resumeBuilds();

        // No image in use or saved conversation needs it yet.
        Queue::assertNotPushed(SealToolkitImage::class);

        $this->dispatch(new ChooseAgentImageCommand($image->id, $this->newActor()->actorId()));

        $this->resumeBuilds();
        $this->resumeBuilds();

        Queue::assertPushedTimes(SealToolkitImage::class, 1);
    }

    public function test_a_build_whose_job_got_lost_gets_a_new_one_and_a_fresh_one_does_not(): void
    {
        $this->resumeBuilds();

        Queue::assertPushedTimes(RunToolkitBuild::class, 1);

        $this->travel(36)->minutes();

        $this->resumeBuilds();

        Queue::assertPushedTimes(RunToolkitBuild::class, 2);
    }

    public function test_a_build_whose_worker_is_gone_is_queued_again(): void
    {
        $this->claim($this->build, 'secret-1');
        $this->resumeBuilds();

        $this->assertTrue($this->build->refresh()->status->is(BuildStatus::Building));

        $this->travel(32)->minutes();
        $this->resumeBuilds();

        $this->assertTrue($this->build->refresh()->status->is(BuildStatus::Queued));
    }

    public function test_a_build_of_a_worker_that_died_is_queued_again_at_the_next_round(): void
    {
        $this->claimOver(self::CLOSED_CONNECTION);
        $this->resumeBuilds();

        $this->assertTrue($this->build->refresh()->status->is(BuildStatus::Queued));
    }

    public function test_a_build_of_a_worker_that_lives_is_left_alone(): void
    {
        $this->claimOver($this->app->make(OpenConnections::class)->currentName());
        $this->travel(20)->minutes();
        $this->resumeBuilds();

        $this->assertTrue($this->build->refresh()->status->is(BuildStatus::Building));
        $this->assertSame(1, $this->build->active_attempt->get());
    }

    public function test_an_interrupted_build_an_image_in_use_needs_is_taken_up_once(): void
    {
        $this->useImageOnANewBase();
        $this->cutOffTwice($this->newBuild());

        $this->resumeBuilds();

        $this->assertTrue($this->newBuild()->status->is(BuildStatus::Queued));

        $this->claim($this->newBuild(), 'secret-3');
        $this->travel(32)->minutes();
        $this->resumeBuilds();
        $this->resumeBuilds();

        $this->assertTrue($this->newBuild()->status->is(BuildStatus::Interrupted));
    }

    public function test_an_interrupted_build_no_image_in_use_needs_is_left(): void
    {
        $this->cutOffTwice($this->build);
        $this->resumeBuilds();

        $this->assertTrue($this->build->refresh()->status->is(BuildStatus::Interrupted));
    }

    public function test_an_update_waits_for_a_build_in_work_and_not_for_a_queued_one(): void
    {
        $reader = $this->app->make(RunningWorkReader::class);

        $this->assertSame([], $reader->lines());

        $this->claim($this->build, 'secret-1');

        $this->assertSame(
            [__('toolkits.running_work', ['toolkits' => $this->build->manifest->chosenLine()])],
            $reader->lines(),
        );
    }

    /**
     * Has an agent use an image of the Search toolkit, then gives the driver another image, so a new build is needed.
     */
    private function useImageOnANewBase(): void
    {
        $image = $this->createImage('Search', ['search']);

        $this->buildImage($image);
        $this->passBuild($this->build);
        $this->dispatch(new ChooseAgentImageCommand($image->id, $this->newActor()->actorId()));

        Queue::fake([RequestLiveImageBuilds::class, RunToolkitBuild::class]);

        $describer = new RenewedBaseDescriber($this->app->make(ProviderImageDescriber::class));

        $this->app->instance(ProviderImageDescriber::class, $describer);
        $this->app->forgetScopedInstances();
        $this->useDockerStandIn();
        $this->observeTarget('claude');

        $this->earlierBuildIds = $this->buildsOf(['search@1'])->pluck('id')->all();

        $this->requestBuild(['search@1']);
    }

    /**
     * The build of the Search toolkit on the new image, as stored now.
     */
    private function newBuild(): ToolkitBuild
    {
        return $this->buildsOf(['search@1'])->whereNotIn('id', $this->earlierBuildIds)->sole();
    }

    /**
     * Claims the build as a worker with the connection to the database.
     */
    private function claimOver(string $connection): void
    {
        $release = $this->app->make(InstalledCatalogueReader::class)->digest();
        $worker = new BuildWorker('secret-1', $release, new Some($connection));

        $this->dispatch(new ClaimToolkitBuildCommand($this->build->id, $this->build->version, $worker));
    }

    /**
     * Runs the job as the schedule does once a minute.
     */
    private function resumeBuilds(): void
    {
        $this->app->call([new ToolkitBuildRecovery(), 'handle']);
    }
}
