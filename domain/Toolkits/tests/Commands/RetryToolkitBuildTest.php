<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Commands;

use Domain\Toolkits\Commands\ImportToolkitCatalogue\ImportToolkitCatalogueCommand;
use Domain\Toolkits\Commands\RetryToolkitBuild\RetryToolkitBuildCommand;
use Domain\Toolkits\Data\RetryToolkitBuildData;
use Domain\Toolkits\Enums\BuildStatus;
use Domain\Toolkits\Enums\ProbeStatus;
use Domain\Toolkits\Exceptions\ToolkitRefused;
use Domain\Toolkits\Models\ToolkitBuild;
use Domain\Toolkits\Tests\Support\RequestsToolkitBuilds;
use Domain\Toolkits\Tests\Support\WorksToolkitAttempts;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RetryToolkitBuildCommand::class)]
final class RetryToolkitBuildTest extends EngineTestCase
{
    use RequestsToolkitBuilds;
    use WorksToolkitAttempts;

    private ToolkitBuild $build;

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

    public function test_two_retries_at_once_leave_one_queued_attempt(): void
    {
        $this->cutOffTwice();

        $version = $this->build->refresh()->version;
        $data = RetryToolkitBuildData::new($version);

        $this->dispatch(new RetryToolkitBuildCommand($this->build->id, $data));
        $this->dispatch(new RetryToolkitBuildCommand($this->build->id, $data));

        $build = $this->build->refresh();

        $this->assertTrue($build->status->is(BuildStatus::Queued));
        $this->assertSame($version + 1, $build->version);
        $this->assertSame(2, $build->countAttempts());
    }

    public function test_retrying_a_partial_build_stops_new_starts_using_its_image_and_a_ready_build_refuses(): void
    {
        $this->claim($this->build, 'secret-1');

        $this->probe($this->build, 1, 'secret-1', 'rg', ProbeStatus::Passed);
        $this->probe($this->build, 1, 'secret-1', 'fd', ProbeStatus::Failed);

        $this->finish($this->build, 1, 'secret-1');
        $this->retryBuild($this->build);

        $this->assertTrue($this->build->refresh()->published_attempt->isEmpty());
        $this->assertSame(1, $this->build->firstAttemptsNumbered(1)->get()->number);

        $this->claim($this->build, 'secret-2');

        $this->probe($this->build, 2, 'secret-2', 'rg', ProbeStatus::Passed);
        $this->probe($this->build, 2, 'secret-2', 'fd', ProbeStatus::Passed);

        $this->finish($this->build, 2, 'secret-2');

        $data = RetryToolkitBuildData::new($this->build->refresh()->version);

        $this->assertThrows(
            fn () => $this->dispatch(new RetryToolkitBuildCommand($this->build->id, $data)),
            ToolkitRefused::class,
            ToolkitRefused::buildReady()->getMessage(),
        );
    }

    public function test_a_retry_requested_at_an_older_version_is_refused(): void
    {
        $this->cutOffTwice();

        $data = RetryToolkitBuildData::new(1);

        $this->assertThrows(
            fn () => $this->dispatch(new RetryToolkitBuildCommand($this->build->id, $data)),
            ToolkitRefused::class,
            ToolkitRefused::stale()->getMessage(),
        );
    }

    public function test_a_retry_without_a_version_retries_the_build_as_it_is_now(): void
    {
        $this->cutOffTwice();

        $version = $this->build->refresh()->version;

        $this->dispatch(new RetryToolkitBuildCommand($this->build->id, RetryToolkitBuildData::new()));

        $build = $this->build->refresh();

        $this->assertTrue($build->status->is(BuildStatus::Queued));
        $this->assertSame($version + 1, $build->version);
    }

    /**
     * Cuts the build off as often as it needs to stay so, as it is queued once more by itself the first time.
     */
    private function cutOffTwice(): void
    {
        $this->claim($this->build, 'secret-1');

        $this->finish($this->build, 1, 'secret-1');

        $this->claim($this->build, 'secret-2');

        $this->finish($this->build, 2, 'secret-2');
    }
}
