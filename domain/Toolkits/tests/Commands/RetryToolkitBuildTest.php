<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Domain\Toolkits\Commands\ImportToolkitCatalog\ImportToolkitCatalogCommand;
use Domain\Toolkits\Commands\RetryToolkitBuild\RetryToolkitBuildCommand;
use Domain\Toolkits\Data\RetryToolkitBuildData;
use Domain\Toolkits\Enums\BuildStatus;
use Domain\Toolkits\Exceptions\ToolkitRefused;
use Domain\Toolkits\Models\ToolkitBuild;
use Domain\Toolkits\Tests\Support\SavesToolkitChoices;
use Domain\Toolkits\Tests\Support\WorksToolkitAttempts;

#[CommandTest(RetryToolkitBuildCommand::class)]
final class RetryToolkitBuildTest extends EngineTestCase
{
    use SavesToolkitChoices;
    use SeedsProfiles;
    use WorksToolkitAttempts;

    private ToolkitBuild $build;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();
        $this->useDockerStandIn();
        $this->holdBuilds();
        $this->dispatch(new ImportToolkitCatalogCommand());

        $profile = $this->profile();

        $this->observeTarget('claude');

        $this->saveKits($profile, 0, ['search@1']);

        $this->build = $this->buildsOf($profile)->sole();
    }

    public function test_two_retries_at_once_leave_one_queued_attempt(): void
    {
        $this->claim($this->build, 'secret-1');

        $this->finish($this->build, 1, 'secret-1');

        $version = $this->build->refresh()->version;
        $retry = RetryToolkitBuildData::from(['version' => $version]);

        $this->dispatch(new RetryToolkitBuildCommand($this->build->id, $retry));
        $this->dispatch(new RetryToolkitBuildCommand($this->build->id, $retry));

        $build = $this->build->refresh();

        $this->assertTrue($build->status->is(BuildStatus::Queued));
        $this->assertSame($version + 1, $build->version);
        $this->assertSame(1, $build->countAttempts());
    }

    public function test_retrying_a_partial_build_stops_new_starts_using_its_image_and_a_ready_build_refuses(): void
    {
        $this->claim($this->build, 'secret-1');

        $this->check($this->build, 1, 'secret-1', 'rg', 'passed');
        $this->check($this->build, 1, 'secret-1', 'fd', 'failed');

        $this->finish($this->build, 1, 'secret-1');
        $this->retryBuild($this->build);

        $this->assertTrue($this->build->refresh()->published_attempt->isEmpty());
        $this->assertSame(1, $this->build->firstAttemptsNumbered(1)->get()->number);

        $this->claim($this->build, 'secret-2');

        $this->check($this->build, 2, 'secret-2', 'rg', 'passed');
        $this->check($this->build, 2, 'secret-2', 'fd', 'passed');

        $this->finish($this->build, 2, 'secret-2');

        $ready = RetryToolkitBuildData::from(['version' => $this->build->refresh()->version]);

        $this->assertThrows(
            fn () => $this->dispatch(new RetryToolkitBuildCommand($this->build->id, $ready)),
            ToolkitRefused::class,
            ToolkitRefused::buildReady()->getMessage(),
        );
    }

    public function test_a_retry_asked_at_an_older_version_is_refused(): void
    {
        $this->claim($this->build, 'secret-1');

        $this->finish($this->build, 1, 'secret-1');

        $stale = RetryToolkitBuildData::from(['version' => 1]);

        $this->assertThrows(
            fn () => $this->dispatch(new RetryToolkitBuildCommand($this->build->id, $stale)),
            ToolkitRefused::class,
            ToolkitRefused::stale()->getMessage(),
        );
    }

    public function test_a_retry_without_a_version_retries_the_build_as_it_is_now(): void
    {
        $this->claim($this->build, 'secret-1');

        $this->finish($this->build, 1, 'secret-1');

        $version = $this->build->refresh()->version;

        $this->dispatch(new RetryToolkitBuildCommand($this->build->id, RetryToolkitBuildData::from([])));

        $build = $this->build->refresh();

        $this->assertTrue($build->status->is(BuildStatus::Queued));
        $this->assertSame($version + 1, $build->version);
    }
}
