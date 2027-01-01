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
use Domain\Toolkits\Models\ToolkitBuild;
use Domain\Toolkits\Tests\Support\CutsOffBuilds;
use Domain\Toolkits\Tests\Support\RequestsToolkitBuilds;
use Override;
use Tests\Drivers\SeenDocker;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(VerifiedProgramReader::class)]
final class VerifiedProgramReaderTest extends EngineTestCase
{
    use CutsOffBuilds;
    use RequestsToolkitBuilds;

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

    /**
     * Has Docker hold the image the worker reported.
     */
    private function keepBuiltImage(): void
    {
        $docker = $this->app->make(DockerService::class);

        $this->assertInstanceOf(SeenDocker::class, $docker);

        $docker->heldImages['built'] = 'sha256:'.str_repeat('f', 64);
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
