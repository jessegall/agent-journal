<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Drivers\Data\ProgramImageData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\IdleImageCleaner;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Actors\ActorsApi;
use Domain\Profiles\Commands\AddProfileAgent\AddProfileAgentCommand;
use Domain\Profiles\Commands\DeleteProfile\DeleteProfileCommand;
use Domain\Profiles\Resources\ProfileResource;
use Domain\Profiles\Support\ProfileToolkitChoiceSource;
use Domain\Profiles\Tests\Support\SavesToolkitChoices;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Domain\Toolkits\Commands\ArchiveToolkitEntry\ArchiveToolkitEntryCommand;
use Domain\Toolkits\Data\ToolkitVersionData;
use Domain\Toolkits\Enums\BuildStatus;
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

#[Tests(ProfileToolkitChoiceSource::class)]
final class ProfileToolkitChoiceSourceTest extends EngineTestCase
{
    use SavesToolkitChoices;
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
        $image = $this->imageFor()->get();

        $this->assertTrue($build->status->is(BuildStatus::Partial));
        $this->assertSame(['demo'], $image->programs);
        $this->assertSame($build->firstAttemptsNumbered(1)->get()->image_digest->get(), $image->imageDigest);

        $this->assertSame([$image->imageDigest], $this->source()->protectedImages([
            $image->imageDigest,
            'sha256:other',
        ]));
    }

    public function test_a_profile_without_toolkits_and_an_agent_without_a_profile_get_no_toolkit_image(): void
    {
        $this->assertTrue($this->imageFor()->isEmpty());

        $loose = $this->source()->imageFor($this->newActor(), new ClaudeAccountProvider(), None::create());

        $this->assertTrue($loose->isEmpty());
    }

    public function test_a_start_waits_while_the_image_is_built(): void
    {
        $this->holdBuilds();
        $this->saveKits($this->profile, 0, ['demo-kit@1']);

        $this->expectException(ToolkitBuildPending::class);

        $this->imageFor();
    }

    public function test_a_start_after_the_agent_image_changed_waits_and_requests_a_build_on_the_new_one(): void
    {
        $this->saveKits($this->profile, 0, ['demo-kit@1']);

        Queue::fake([ObserveToolkitTarget::class]);

        foreach (array_keys($this->docker()->heldImages) as $tag) {
            $this->docker()->heldImages[$tag] = 'sha256:'.hash('sha256', "other {$tag}");
        }

        $this->assertThrows(fn () => $this->imageFor(), ToolkitBuildPending::class);

        Queue::assertPushed(ObserveToolkitTarget::class);
    }

    public function test_a_start_whose_image_docker_lost_waits_while_it_is_built_again(): void
    {
        $this->saveKits($this->profile, 0, ['demo-kit@1']);

        $lost = $this->imageFor()->get();

        $this->docker()->heldImages = array_diff($this->docker()->heldImages, [$lost->imageDigest]);

        $this->assertThrows(fn () => $this->imageFor(), ToolkitBuildPending::class);

        $image = $this->imageFor()->get();

        $this->assertContains($image->imageDigest, $this->docker()->heldImages);
        $this->assertCount(2, $this->buildsOf($this->profile)->sole()->attempts);
    }

    public function test_the_image_of_a_profile_stays_however_long_no_agent_starts(): void
    {
        $this->saveKits($this->profile, 0, ['demo-kit@1']);

        $image = $this->imageFor()->get();

        $this->travel(30)->days();

        $this->app->call(IdleImageCleaner::class);

        $this->assertContains($image->imageDigest, $this->docker()->heldImages);
    }

    public function test_a_start_on_a_profile_whose_build_failed_is_refused_for_good(): void
    {
        $this->docker()->exitCode = 1;

        $this->saveKits($this->profile, 0, ['demo-kit@1']);

        $this->expectException(ToolkitRefused::class);

        $this->imageFor();
    }

    public function test_a_toolkit_a_profile_uses_cannot_be_archived_until_that_profile_is_deleted(): void
    {
        $writer = $this->profile(['name' => 'Writer']);
        $kit = $this->createEntry('my-kit', $this->kitValue([], ['demo-kit@1']));
        $archive = new ArchiveToolkitEntryCommand($kit->id, ToolkitVersionData::from(['version' => 1]));

        $this->saveKits($writer, 0, ['my-kit@1']);

        $this->assertThrows(
            fn () => $this->dispatch($archive),
            ToolkitRefused::class,
            ToolkitRefused::inUse(1, [$writer->name])->getMessage(),
        );

        $this->dispatch(new DeleteProfileCommand($writer->id));
        $this->dispatch($archive);

        $this->assertTrue($kit->refresh()->archived_at->isDefined());
    }

    public function test_an_older_session_keeps_the_image_it_ran_on_after_its_profile_changed(): void
    {
        $this->saveKits($this->profile, 0, ['both-kit@1']);

        $first = $this->imageFor();

        $this->saveKits($this->profile, 1, ['demo-kit@1']);

        $this->assertEquals($first, $this->imageFor($first));
        $this->assertSame(['demo'], $this->imageFor()->get()->programs);
    }

    public function test_a_session_of_an_image_nothing_here_made_is_not_resolved(): void
    {
        $this->saveKits($this->profile, 0, ['demo-kit@1']);

        $strange = ProgramImageData::from([
            ...$this->imageFor()->get()->toArray(),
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

    public function test_a_toolkit_page_lists_the_images_that_have_it_and_the_images_it_can_go_on(): void
    {
        $writer = $this->profile(['name' => 'Writer']);

        $this->saveKits($this->profile, 0, ['demo-kit@1']);

        $address = ToolkitListFilter::addressOf($this->entryWithKey('demo-kit'));

        $this->get($address)->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.sections.1.lines.0.text', $this->profile->name)
            ->where('reader.sections.1.lines.0.href', route('profiles.images.show', $this->profile->id))
            ->where('position.images', fn ($images): bool => collect($images)
                ->whereIn('recordId', [$this->profile->id, $writer->id])
                ->pluck('hasToolkit', 'recordId')
                ->all() == [
                    $this->profile->id => true,
                    $writer->id => false,
                ]));
    }
}
