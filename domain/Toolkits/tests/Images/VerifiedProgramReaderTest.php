<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Images;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Data\DriverImageData;
use App\Engine\Options\Option;
use Domain\Toolkits\Commands\ImportToolkitCatalogue\ImportToolkitCatalogueCommand;
use Domain\Toolkits\Enums\BuildStatus;
use Domain\Toolkits\Enums\ProbeStatus;
use Domain\Toolkits\Exceptions\ToolkitBuildPending;
use Domain\Toolkits\Exceptions\ToolkitRefused;
use Domain\Toolkits\Images\VerifiedProgramReader;
use Domain\Toolkits\Jobs\RunToolkitBuild;
use Domain\Toolkits\Models\ToolkitBuild;
use Domain\Toolkits\Tests\Support\CutsOffBuilds;
use Domain\Toolkits\Tests\Support\RequestsToolkitBuilds;
use Domain\Toolkits\Tests\Support\UnsealsBuilds;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Drivers\SeenDocker;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(VerifiedProgramReader::class)]
final class VerifiedProgramReaderTest extends EngineTestCase
{
    use CutsOffBuilds;
    use RequestsToolkitBuilds;
    use UnsealsBuilds;

    private ToolkitBuild $build;

    /**
     * {@inheritDoc}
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

    public function test_a_start_queues_an_interrupted_build_again_and_starts_once_it_is_built(): void
    {
        $this->cutOffTwice($this->build);

        $this->assertStartWaits('first');
        $this->assertTrue($this->build->refresh()->status->is(BuildStatus::Queued));
        $this->assertStartWaits('first');

        $this->claim($this->build, 'secret-1');
        $this->probe($this->build, 3, 'secret-1', 'rg', ProbeStatus::Passed);
        $this->probe($this->build, 3, 'secret-1', 'fd', ProbeStatus::Passed);
        $this->finish($this->build, 3, 'secret-1');
        $this->keepBuiltImage();

        $this->assertTrue($this->imageFor('first')->isDefined());
    }

    public function test_a_build_interrupted_again_refuses_the_agent_that_waited_and_not_the_next_one(): void
    {
        $this->cutOffTwice($this->build);
        $this->assertStartWaits('first');

        $this->cutOffTwice($this->build);

        $this->assertThrows(
            fn () => $this->imageFor('first'),
            ToolkitRefused::class,
            ToolkitRefused::buildInterrupted($this->build->manifest->chosenLine())->getMessage(),
        );
        $this->assertTrue($this->build->refresh()->status->is(BuildStatus::Interrupted));

        $this->assertStartWaits('second');
    }

    public function test_a_failed_build_refuses_the_start(): void
    {
        $this->claim($this->build, 'secret-1');
        $this->finish($this->build, 1, 'secret-1', hasFailedInstall: true);

        $this->assertThrows(
            fn () => $this->imageFor('first'),
            ToolkitRefused::class,
            ToolkitRefused::buildFailed($this->build->manifest->chosenLine())->getMessage(),
        );
        $this->assertTrue($this->build->refresh()->status->is(BuildStatus::Failed));
    }

    public function test_a_start_on_an_image_without_a_seal_seals_it_here_and_now(): void
    {
        $this->leaveImageUnsealed();

        $this->assertFalse($this->imageFor('first')->get()->lacksSeal());

        Queue::assertNothingPushed();
    }

    public function test_a_conversation_on_an_image_without_a_seal_goes_on_with_the_same_image_and_its_seal(): void
    {
        $this->leaveImageUnsealed();
        $pinned = $this->build->refresh()->publishedImage()->get();
        $claude = $this->app->make(AccountProviderRegistry::class)->of('claude');

        $sealed = $this->app->make(VerifiedProgramReader::class)->sealedImageOf($claude, $pinned)->get();

        $this->assertFalse($sealed->lacksSeal());
        $this->assertSame($pinned->imageDigest, $sealed->imageDigest);
    }

    /**
     * Has the build pass and keeps its image as a version without seals did.
     */
    private function leaveImageUnsealed(): void
    {
        $this->passBuild($this->build);
        $this->keepBuiltImage();
        $this->unsealBuilds();

        Queue::fake([RunToolkitBuild::class]);
    }

    /**
     * Has Docker hold the image the worker reported.
     */
    private function keepBuiltImage(): void
    {
        $docker = $this->app->make(DockerService::class);

        $this->assertInstanceOf(SeenDocker::class, $docker);

        $image = 'sha256:'.str_repeat('f', 64);
        $docker->heldImages['built'] = $image;
        // A built image carries the labels of the provider image it was built on.
        $docker->imageLabels[$image] = $docker->imageLabels[$this->build->target->providerImage] ?? [];
    }

    /**
     * Asserts that the start of the agent waits for the build.
     */
    private function assertStartWaits(string $actorId): void
    {
        $this->assertThrows(fn () => $this->imageFor($actorId), ToolkitBuildPending::class);
    }

    /**
     * The image a start of the agent on the Search toolkit gets.
     *
     * @return Option<DriverImageData>
     */
    private function imageFor(string $actorId): Option
    {
        $claude = $this->app->make(AccountProviderRegistry::class)->of('claude');

        return $this->app->make(VerifiedProgramReader::class)->imageOf(['search@1'], $claude, $actorId);
    }
}
