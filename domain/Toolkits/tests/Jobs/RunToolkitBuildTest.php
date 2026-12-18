<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Jobs;

use App\Drivers\Contracts\LockedFileSource;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Profiles\Resources\ProfileResource;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Domain\Toolkits\Enums\BuildStatus;
use Domain\Toolkits\Exceptions\ReleaseFileRefused;
use Domain\Toolkits\Images\ToolkitImageInstaller;
use Domain\Toolkits\Jobs\RunToolkitBuild;
use Domain\Toolkits\Tests\Support\RefusingFileSource;
use Domain\Toolkits\Tests\Support\SavesToolkitChoices;
use Domain\Toolkits\Tests\Support\UsesTestCatalogs;
use Illuminate\Http\Client\ConnectionException;
use Tests\Drivers\SeenDocker;
use Throwable;

#[Tests(RunToolkitBuild::class)]
final class RunToolkitBuildTest extends EngineTestCase
{
    use SavesToolkitChoices;
    use SeedsProfiles;
    use UsesTestCatalogs;

    /**
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();
        $this->useDockerStandIn();
        $this->importCatalogue('first');
        $this->observeTarget('claude');
    }

    public function test_saving_a_kit_leads_to_a_built_image_without_any_further_step(): void
    {
        $profile = $this->profile();

        $this->saveKits($profile, 0, ['demo-kit@1']);

        $build = $this->buildsOf($profile)->sole();
        $attempt = $build->firstAttemptsNumbered(1)->get();

        $this->assertTrue($build->status->is(BuildStatus::Ready));
        $this->assertSame(['demo'], $build->publishedTools());
        $this->assertSame(['demo-files'], $attempt->steps);
        $this->assertTrue($attempt->image_digest->isDefined());
        $this->assertTrue($attempt->ended_at->isDefined());
    }

    public function test_a_tool_whose_program_does_not_run_is_left_out_and_the_others_are_offered(): void
    {
        $this->importCatalogue('two-steps');

        $this->docker()->containerExitCodes = [
            0,
            0,
            127,
        ];

        $profile = $this->profile();

        $this->saveKits($profile, 0, ['both-kit@1']);

        $build = $this->buildsOf($profile)->sole();

        $this->assertTrue($build->status->is(BuildStatus::Partial));
        $this->assertSame(['demo'], $build->publishedTools());
    }

    public function test_a_driver_that_does_not_run_fails_the_build(): void
    {
        $this->docker()->exitCode = 1;

        $profile = $this->profile();

        $this->saveKits($profile, 0, ['demo-kit@1']);

        $build = $this->buildsOf($profile)->sole();

        $this->assertTrue($build->status->is(BuildStatus::Failed));
        $this->assertTrue($build->published_attempt->isEmpty());
    }

    public function test_a_second_profile_with_the_same_choice_installs_nothing_again(): void
    {
        $this->saveKits($this->profile(), 0, ['demo-kit@1']);

        $installed = count($this->docker()->builtImages);

        $this->saveKits($this->profile(['name' => 'Reviewer']), 0, ['demo-kit@1']);

        $this->assertCount($installed, $this->docker()->builtImages);
    }

    public function test_a_second_delivery_of_a_claimed_build_runs_nothing(): void
    {
        $profile = $this->profile();

        $this->saveKits($profile, 0, ['demo-kit@1']);

        $build = $this->buildsOf($profile)->sole();
        $installed = count($this->docker()->builtImages);

        new RunToolkitBuild($build->id, 1)->handle($this->app->make(ToolkitImageInstaller::class));

        $this->assertSame(1, $build->countAttempts());
        $this->assertCount($installed, $this->docker()->builtImages);
    }

    public function test_dropping_one_kit_reuses_the_step_that_stays_and_only_assembles_again(): void
    {
        $this->importCatalogue('two-steps');

        $profile = $this->profile();

        $this->saveKits($profile, 0, ['both-kit@1']);

        $installed = count($this->docker()->builtImages);

        $this->saveKits($profile, 1, ['demo-kit@1']);

        $latest = $this->buildsOf($profile)->firstWhere('selection_digest', $this->selectionOf($profile)->applied_digest->get());

        $this->assertSame(['demo-files'], $latest->firstAttemptsNumbered(1)->get()->steps);
        $this->assertCount($installed + 1, $this->docker()->builtImages);
    }

    public function test_files_unlike_the_reviewed_ones_fail_the_build(): void
    {
        $this->importCatalogue('two-steps');

        $profile = $this->profile();

        $this->saveWhileDownloadsStop($profile, ReleaseFileRefused::digest('extra'));

        $this->assertTrue($this->buildsOf($profile)->sole()->status->is(BuildStatus::Failed));
    }

    public function test_a_lost_connection_interrupts_the_build(): void
    {
        $this->importCatalogue('two-steps');

        $profile = $this->profile();

        $this->saveWhileDownloadsStop($profile, new ConnectionException('Connection reset'));

        $this->assertTrue($this->buildsOf($profile)->sole()->status->is(BuildStatus::Interrupted));
    }

    /**
     * Saves the kit of both steps while every download stops with the fault, which the build's job passes on.
     */
    private function saveWhileDownloadsStop(ProfileResource $profile, Throwable $fault): void
    {
        $this->app->instance(LockedFileSource::class, new RefusingFileSource($fault));

        $this->assertThrows(fn () => $this->saveKits($profile, 0, ['both-kit@1']), $fault::class);
    }

    /**
     * The Docker stand-in in place.
     */
    private function docker(): SeenDocker
    {
        return $this->app->make(DockerService::class);
    }
}
