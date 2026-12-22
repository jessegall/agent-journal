<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Drivers\Data\DriverImageData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\IdleImageCleaner;
use Domain\Profiles\Commands\AddProfileAgent\AddProfileAgentCommand;
use Domain\Profiles\Resources\ProfileResource;
use Domain\Profiles\Support\ProfileToolkitChoiceSource;
use Domain\Profiles\Tests\Support\PicksImages;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Domain\Toolkits\Commands\ArchiveToolkitEntry\ArchiveToolkitEntryCommand;
use Domain\Toolkits\Data\ToolkitVersionData;
use Domain\Toolkits\Enums\BuildStatus;
use Domain\Toolkits\Enums\ImageStatus;
use Domain\Toolkits\Exceptions\ToolkitBuildPending;
use Domain\Toolkits\Exceptions\ToolkitRefused;
use Domain\Toolkits\Http\Filters\ToolkitListFilter;
use Domain\Toolkits\Images\ToolkitImageSource;
use Domain\Toolkits\Jobs\ObserveToolkitTarget;
use Domain\Toolkits\Tests\Support\SeedsToolkitEntries;
use Domain\Toolkits\Tests\Support\UsesTestCatalogs;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\Drivers\SeenDocker;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(ProfileToolkitChoiceSource::class)]
final class ProfileToolkitChoiceSourceTest extends EngineTestCase
{
    use PicksImages;
    use SeedsProfiles;
    use SeedsToolkitEntries;
    use UsesTestCatalogs;

    private ProfileResource $profile;

    private Actor $agent;

    /**
     * @return void
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();
        $this->useDockerStandIn();
        $this->importCatalogue('two-steps');
        $this->observeTarget('claude');

        $this->profile = $this->profile();

        $this->agent = $this->newActor();

        $this->dispatch(new AddProfileAgentCommand($this->profile->id, $this->agent->actorId()));
    }

    public function test_an_agent_starts_on_the_checked_image_its_profile_picked_with_the_names_that_passed(): void
    {
        $this->docker()->containerExitCodes = [0, 0, 127];

        $image = $this->pickBuiltImage($this->profile, ['both-kit']);

        $build = $this->buildsOfImage($image)->sole();
        $started = $this->imageFor()->get();

        $this->assertTrue($build->status->is(BuildStatus::Partial));
        $this->assertSame(['demo'], $started->commands);
        $this->assertSame($build->firstAttemptsNumbered(1)->get()->image_digest->get(), $started->imageDigest);

        $actual = $this->source()->protectedImages([$started->imageDigest, 'sha256:other']);

        $this->assertSame([$started->imageDigest], $actual);
    }

    public function test_a_profile_without_an_image_and_an_agent_without_a_profile_get_no_toolkit_image(): void
    {
        $this->assertTrue($this->imageFor()->isEmpty());

        $loose = $this->source()->imageFor($this->newActor(), new ClaudeAccountProvider(), None::create());

        $this->assertTrue($loose->isEmpty());
    }

    public function test_an_image_still_in_its_first_build_starts_agents_on_the_agent_image(): void
    {
        $this->holdBuilds();
        $this->pickBuiltImage($this->profile, ['demo-kit']);

        $this->assertTrue($this->imageFor()->isEmpty());
    }

    public function test_a_start_after_the_agent_image_changed_waits_and_requests_a_build_on_the_new_one(): void
    {
        $this->pickBuiltImage($this->profile, ['demo-kit']);

        Queue::fake([ObserveToolkitTarget::class]);

        foreach (array_keys($this->docker()->heldImages) as $tag) {
            $this->docker()->heldImages[$tag] = 'sha256:'.hash('sha256', "other {$tag}");
        }

        $this->assertThrows(fn () => $this->imageFor(), ToolkitBuildPending::class);

        Queue::assertPushed(ObserveToolkitTarget::class);
    }

    public function test_a_start_whose_image_docker_lost_waits_while_it_is_built_again(): void
    {
        $image = $this->pickBuiltImage($this->profile, ['demo-kit']);

        $lost = $this->imageFor()->get();

        $this->docker()->heldImages = array_diff($this->docker()->heldImages, [$lost->imageDigest]);

        $this->assertThrows(fn () => $this->imageFor(), ToolkitBuildPending::class);

        $started = $this->imageFor()->get();

        $this->assertContains($started->imageDigest, $this->docker()->heldImages);
        $this->assertCount(2, $this->buildsOfImage($image)->sole()->attempts);
    }

    public function test_the_image_of_a_profile_stays_however_long_no_agent_starts(): void
    {
        $this->pickBuiltImage($this->profile, ['demo-kit']);

        $started = $this->imageFor()->get();

        $this->travel(30)->days();

        $this->app->call(IdleImageCleaner::class);

        $this->assertContains($started->imageDigest, $this->docker()->heldImages);
    }

    public function test_a_failed_build_leaves_agents_on_the_last_good_build(): void
    {
        $image = $this->pickBuiltImage($this->profile, ['demo-kit']);
        $good = $this->imageFor()->get();

        $this->docker()->exitCode = 1;

        $this->changeToolkits($image, ['both-kit']);
        $this->buildImage($image);

        $this->assertTrue($this->storedImage($image)->status->is(ImageStatus::Failed));
        $this->assertEquals($good, $this->imageFor()->get());
    }

    public function test_a_toolkit_an_image_holds_cannot_be_archived_until_the_image_lets_it_go(): void
    {
        $kit = $this->createEntry('my-kit', $this->kitValue([], ['demo-kit@1']));
        $archive = new ArchiveToolkitEntryCommand($kit->id, ToolkitVersionData::new(1));
        $image = $this->createImage('Writer', ['my-kit']);

        $expectedMessage = ToolkitRefused::inUse(1, ['Writer'])->getMessage();

        $this->assertThrows(fn () => $this->dispatch($archive), ToolkitRefused::class, $expectedMessage);

        $this->changeToolkits($image, []);
        $this->dispatch($archive);

        $this->assertTrue($kit->refresh()->archived_at->isDefined());
    }

    public function test_an_older_session_keeps_the_image_it_ran_on_after_the_image_was_built_again(): void
    {
        $image = $this->pickBuiltImage($this->profile, ['both-kit']);

        $first = $this->imageFor();

        $this->changeToolkits($image, ['demo-kit']);
        $this->buildImage($image);

        $this->assertEquals($first, $this->imageFor($first));
        $this->assertSame(['demo'], $this->imageFor()->get()->commands);
    }

    public function test_a_session_of_an_image_nothing_here_made_is_not_resolved(): void
    {
        $this->pickBuiltImage($this->profile, ['demo-kit']);

        $strange = DriverImageData::from([
            ...$this->imageFor()->get()->toArray(),
            'proofDigest' => str_repeat('0', 64),
        ]);

        $this->assertTrue($this->imageFor(new Some($strange))->isEmpty());
    }

    public function test_the_source_names_the_profiles_and_drivers_that_picked_an_image(): void
    {
        $image = $this->createImage('Shared');

        $this->pick($this->profile, $image);
        $this->pick($this->profile(['name' => 'Another']), $image);

        $source = $this->app->make(ProfileToolkitChoiceSource::class);

        $this->assertSame(['Another', $this->profile->name], $source->usersOfImage($image->id));
        $this->assertSame(['claude'], $source->driversOfImage($image->id));
        $this->assertSame($image->id, $source->imageOfActor($this->agent->actorId())->get());
    }

    /**
     * What the source gives the agent on Claude.
     *
     * @param  Option<DriverImageData>  $pin
     * @return Option<DriverImageData>
     */
    private function imageFor(Option $pin = new None()): Option
    {
        return $this->source()->imageFor($this->agent, new ClaudeAccountProvider(), $pin);
    }

    /**
     * The source as the engine makes it.
     */
    private function source(): ToolkitImageSource
    {
        return $this->app->make(ToolkitImageSource::class);
    }

    /**
     * The Docker stand-in in place.
     */
    private function docker(): SeenDocker
    {
        return $this->app->make(DockerService::class);
    }

    public function test_a_toolkit_page_lists_the_images_that_hold_it(): void
    {
        $image = $this->createImage('Writer', ['demo-kit']);

        $address = ToolkitListFilter::addressOf($this->entryWithKey('demo-kit'));

        $this->get($address)->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.sections.1.lines.0.text', 'Writer')
            ->where('reader.sections.1.lines.0.href', route('toolkits.images.show', $image->id)));
    }
}
