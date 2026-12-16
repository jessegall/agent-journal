<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Drivers\Data\ProgramImageData;
use App\Engine\Sessions\IdleImageCleaner;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Actors\ActorsApi;
use Domain\Profiles\Commands\AddProfileAgent\AddProfileAgentCommand;
use Domain\Profiles\Resources\ProfileResource;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Domain\Toolkits\Enums\BuildStatus;
use Domain\Toolkits\Exceptions\ToolkitBuildPending;
use Domain\Toolkits\Exceptions\ToolkitRefused;
use Domain\Toolkits\Images\ProfileImageSource;
use Domain\Toolkits\Jobs\ObserveToolkitTarget;
use Domain\Toolkits\Tests\Support\SavesToolkitChoices;
use Domain\Toolkits\Tests\Support\UsesTestCatalogs;
use Illuminate\Support\Facades\Queue;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;
use Tests\Drivers\SeenDocker;

#[Tests(ProfileImageSource::class)]
final class ProfileImageSourceTest extends EngineTestCase
{
    use SavesToolkitChoices;
    use SeedsProfiles;
    use UsesTestCatalogs;

    private ProfileResource $profile;

    private Actor $agent;

    /**
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();
        $this->useDockerStandIn();
        $this->importCatalog('two-steps');
        $this->observeTarget('claude');

        $this->profile = $this->profile();

        $actors = $this->domain(ActorsApi::class);

        $this->agent = $actors->findOrFail($actors->create()->id);

        $this->dispatch(new AddProfileAgentCommand($this->profile->id, $this->agent->getKey()));
    }

    public function test_an_agent_starts_on_the_checked_image_of_its_profile_with_the_names_that_passed(): void
    {
        $this->docker()->containerExitCodes = [
            0,
            0,
            127,
        ];

        $this->saveKits($this->profile, 0, ['both-kit@1']);

        $build = $this->buildsOf($this->profile)->sole();
        $image = $this->imageFor(None::create())->get();

        $this->assertTrue($build->status->is(BuildStatus::Partial));
        $this->assertSame(['demo'], $image->programs);
        $this->assertSame($build->firstAttemptsNumbered(1)->get()->image_digest->get(), $image->imageDigest);

        $this->assertSame([$image->imageDigest], $this->source()->protectedImages([
            $image->imageDigest,
            'sha256:other',
        ]));
    }

    public function test_a_profile_without_toolkits_and_an_agent_without_a_profile_get_no_image_of_their_own(): void
    {
        $this->assertTrue($this->imageFor(None::create())->isEmpty());

        $loose = $this->source()->imageFor($this->newActor(), new ClaudeAccountProvider(), None::create());

        $this->assertTrue($loose->isEmpty());
    }

    public function test_a_start_waits_while_the_image_is_built(): void
    {
        $this->holdBuilds();
        $this->saveKits($this->profile, 0, ['demo-kit@1']);

        $this->expectException(ToolkitBuildPending::class);

        $this->imageFor(None::create());
    }

    public function test_a_start_after_the_agent_image_changed_waits_and_asks_for_a_build_on_the_new_one(): void
    {
        $this->saveKits($this->profile, 0, ['demo-kit@1']);

        Queue::fake([ObserveToolkitTarget::class]);

        foreach (array_keys($this->docker()->heldImages) as $tag) {
            $this->docker()->heldImages[$tag] = 'sha256:'.hash('sha256', "other {$tag}");
        }

        $this->assertThrows(fn () => $this->imageFor(None::create()), ToolkitBuildPending::class);

        Queue::assertPushed(ObserveToolkitTarget::class);
    }

    public function test_a_start_whose_image_docker_lost_waits_while_it_is_built_again(): void
    {
        $this->saveKits($this->profile, 0, ['demo-kit@1']);

        $lost = $this->imageFor(None::create())->get();

        $this->docker()->heldImages = array_diff($this->docker()->heldImages, [$lost->imageDigest]);

        $this->assertThrows(fn () => $this->imageFor(None::create()), ToolkitBuildPending::class);

        $image = $this->imageFor(None::create())->get();

        $this->assertContains($image->imageDigest, $this->docker()->heldImages);
        $this->assertCount(2, $this->buildsOf($this->profile)->sole()->attempts);
    }

    public function test_the_image_of_a_profile_stays_however_long_no_agent_starts(): void
    {
        $this->saveKits($this->profile, 0, ['demo-kit@1']);

        $image = $this->imageFor(None::create())->get();

        $this->travel(30)->days();

        $this->app->call(IdleImageCleaner::class);

        $this->assertContains($image->imageDigest, $this->docker()->heldImages);
    }

    public function test_a_start_on_a_profile_whose_build_failed_is_refused_for_good(): void
    {
        $this->docker()->exitCode = 1;

        $this->saveKits($this->profile, 0, ['demo-kit@1']);

        $this->expectException(ToolkitRefused::class);

        $this->imageFor(None::create());
    }

    public function test_an_older_session_keeps_the_image_it_ran_on_after_its_profile_changed(): void
    {
        $this->saveKits($this->profile, 0, ['both-kit@1']);

        $first = $this->imageFor(None::create());

        $this->saveKits($this->profile, 1, ['demo-kit@1']);

        $this->assertEquals($first, $this->imageFor($first));
        $this->assertSame(['demo'], $this->imageFor(None::create())->get()->programs);
    }

    public function test_a_session_of_an_image_nothing_here_made_is_not_answered(): void
    {
        $this->saveKits($this->profile, 0, ['demo-kit@1']);

        $strange = ProgramImageData::from([
            ...$this->imageFor(None::create())->get()->toArray(),
            'proofDigest' => str_repeat('0', 64),
        ]);

        $this->assertTrue($this->imageFor(new Some($strange))->isEmpty());
    }

    /**
     * What the source gives the agent on Claude.
     *
     * @param  Option<ProgramImageData>  $pin
     * @return Option<ProgramImageData>
     */
    private function imageFor(Option $pin): Option
    {
        return $this->source()->imageFor($this->agent, new ClaudeAccountProvider(), $pin);
    }

    /**
     * The source as the engine makes it.
     */
    private function source(): ProfileImageSource
    {
        return $this->app->make(ProfileImageSource::class);
    }

    /**
     * The Docker stand-in in place.
     */
    private function docker(): SeenDocker
    {
        return $this->app->make(DockerService::class);
    }
}
