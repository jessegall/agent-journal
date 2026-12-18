<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Toolkits\Commands\ImportToolkitCatalog\ImportToolkitCatalogueCommand;
use Domain\Toolkits\Commands\RequestToolkitBuild\RequestToolkitBuildCommand;
use Domain\Toolkits\Enums\BuildStatus;
use Domain\Toolkits\Jobs\ObserveToolkitTarget;
use Domain\Toolkits\Jobs\RunToolkitBuild;
use Domain\Toolkits\Tests\Support\RequestsToolkitBuilds;
use Illuminate\Support\Facades\Queue;
use Override;

#[CommandTest(RequestToolkitBuildCommand::class)]
final class RequestToolkitBuildTest extends EngineTestCase
{
    use RequestsToolkitBuilds;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();
        $this->useDockerStandIn();
        $this->holdBuilds();
        $this->dispatch(new ImportToolkitCatalogueCommand());
    }

    public function test_toolkits_on_a_known_target_get_one_queued_build(): void
    {
        $this->observeTarget('claude');

        $build = $this->dispatch(new RequestToolkitBuildCommand(['search@1'], 'claude'))->get();

        $this->assertTrue($build->status->is(BuildStatus::Queued));
        Queue::assertPushed(RunToolkitBuild::class, 1);
    }

    public function test_the_same_toolkits_asked_for_again_find_the_build_they_have(): void
    {
        $this->observeTarget('claude');

        $first = $this->dispatch(new RequestToolkitBuildCommand(['search@1'], 'claude'))->get();
        $second = $this->dispatch(new RequestToolkitBuildCommand(['search@1'], 'claude'))->get();

        $this->assertSame($first->id, $second->id);
        $this->assertCount(1, $this->buildsOf(['search@1']));
    }

    public function test_an_unknown_target_is_observed_before_any_build(): void
    {
        Queue::fake([ObserveToolkitTarget::class, RunToolkitBuild::class]);

        $build = $this->dispatch(new RequestToolkitBuildCommand(['search@1'], 'claude'));

        $this->assertTrue($build->isEmpty());
        $this->assertCount(0, $this->buildsOf(['search@1']));
        Queue::assertPushed(ObserveToolkitTarget::class, 1);
    }

    public function test_no_toolkits_need_no_build(): void
    {
        $this->observeTarget('claude');

        $build = $this->dispatch(new RequestToolkitBuildCommand([], 'claude'));

        $this->assertTrue($build->isEmpty());
        Queue::assertNotPushed(RunToolkitBuild::class);
    }
}
