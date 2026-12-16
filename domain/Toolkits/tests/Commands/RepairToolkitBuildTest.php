<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Domain\Toolkits\Commands\RepairToolkitBuild\RepairToolkitBuildCommand;
use Domain\Toolkits\Enums\BuildStatus;
use Domain\Toolkits\Jobs\RunToolkitBuild;
use Domain\Toolkits\Models\ToolkitBuild;
use Domain\Toolkits\Tests\Support\SavesToolkitChoices;
use Domain\Toolkits\Tests\Support\UsesTestCatalogs;
use Illuminate\Support\Facades\Queue;

#[CommandTest(RepairToolkitBuildCommand::class)]
final class RepairToolkitBuildTest extends EngineTestCase
{
    use SavesToolkitChoices;
    use SeedsProfiles;
    use UsesTestCatalogs;

    private ToolkitBuild $build;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();
        $this->useDockerStandIn();
        $this->importCatalogue('two-steps');
        $this->observeTarget('claude');

        $profile = $this->profile();

        $this->saveKits($profile, 0, ['demo-kit@1']);

        $this->build = $this->buildsOf($profile)->sole();
    }

    public function test_a_ready_build_whose_image_is_gone_is_queued_once(): void
    {
        $this->holdBuilds();

        $missingDigest = $this->build->publishedImage()->get()->imageDigest;

        $this->dispatch(new RepairToolkitBuildCommand($this->build->id, $missingDigest));
        $this->dispatch(new RepairToolkitBuildCommand($this->build->id, $missingDigest));

        $this->assertTrue($this->build->refresh()->status->is(BuildStatus::Queued));
        Queue::assertPushedTimes(RunToolkitBuild::class, 1);
    }

    public function test_a_build_that_publishes_another_image_by_now_stays_ready(): void
    {
        $this->holdBuilds();

        $this->dispatch(new RepairToolkitBuildCommand($this->build->id, 'sha256:older'));

        $this->assertTrue($this->build->refresh()->status->is(BuildStatus::Ready));
        Queue::assertNothingPushed();
    }
}
