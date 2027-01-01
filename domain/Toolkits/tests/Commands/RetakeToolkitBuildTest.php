<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Commands;

use Domain\Toolkits\Commands\ImportToolkitCatalogue\ImportToolkitCatalogueCommand;
use Domain\Toolkits\Commands\RetakeToolkitBuild\RetakeToolkitBuildCommand;
use Domain\Toolkits\Enums\BuildStatus;
use Domain\Toolkits\Jobs\RunToolkitBuild;
use Domain\Toolkits\Models\ToolkitBuild;
use Domain\Toolkits\Tests\Support\CutsOffBuilds;
use Domain\Toolkits\Tests\Support\RequestsToolkitBuilds;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RetakeToolkitBuildCommand::class)]
final class RetakeToolkitBuildTest extends EngineTestCase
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

    public function test_an_interrupted_build_is_queued_with_a_worker_job(): void
    {
        $this->cutOffTwice($this->build);

        $this->dispatch(new RetakeToolkitBuildCommand($this->build->id));

        $build = $this->build->refresh();

        $this->assertTrue($build->status->is(BuildStatus::Queued));
        Queue::assertPushed(
            RunToolkitBuild::class,
            static fn (RunToolkitBuild $job): bool => $job->version === $build->version,
        );
    }

    public function test_a_build_taken_up_and_cut_off_again_stays_interrupted(): void
    {
        $this->cutOffTwice($this->build);
        $this->dispatch(new RetakeToolkitBuildCommand($this->build->id));
        $this->cutOffTwice($this->build);

        $this->dispatch(new RetakeToolkitBuildCommand($this->build->id));

        $this->assertTrue($this->build->refresh()->status->is(BuildStatus::Interrupted));
    }
}
