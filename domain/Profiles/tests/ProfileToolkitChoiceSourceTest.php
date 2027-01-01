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
use App\Engine\Sessions\Enums\DriverImageStatus;
use App\Engine\Sessions\Models\DriverImage;
use App\Engine\Sessions\ReplacedImageCleaner;
use Domain\Profiles\Commands\AddProfileAgent\AddProfileAgentCommand;
use Domain\Profiles\Commands\UpdateProfile\UpdateProfileCommand;
use Domain\Profiles\Data\UpdateProfileData;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Resources\ProfileResource;
use Domain\Profiles\Support\ProfileToolkitChoiceSource;
use Domain\Profiles\Tests\Support\PicksImages;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Domain\Toolkits\Commands\ArchiveToolkitEntry\ArchiveToolkitEntryCommand;
use Domain\Toolkits\Commands\DeleteToolkitImage\DeleteToolkitImageCommand;
use Domain\Toolkits\Contracts\ToolkitsApi;
use Domain\Toolkits\Data\ToolkitVersionData;
use Domain\Toolkits\Enums\BuildStatus;
use Domain\Toolkits\Enums\ImageStatus;
use Domain\Toolkits\Exceptions\ToolkitBuildPending;
use Domain\Toolkits\Exceptions\ToolkitRefused;
use Domain\Toolkits\Http\Filters\ToolkitListFilter;
use Domain\Toolkits\Images\ToolkitImageSource;
use Domain\Toolkits\Images\UsedToolkitImages;
use Domain\Toolkits\Jobs\ObserveToolkitTarget;
use Domain\Toolkits\Models\ToolkitImage;
use Domain\Toolkits\Resources\ToolkitImageResource;
use Domain\Toolkits\Tests\Support\SeedsToolkitEntries;
use Domain\Toolkits\Tests\Support\UsesTestCatalogues;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\Drivers\SeenDocker;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(ProfileToolkitChoiceSource::class)]
final class ProfileToolkitChoiceSourceTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use PicksImages;
    use SeedsProfiles;
    use SeedsToolkitEntries;
    use UsesTestCatalogues;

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

    public function test_an_image_a_profile_picked_is_deleted_only_once_the_profile_lets_go(): void
    {
        $image = $this->createImage('Web tools');

        $this->pick($this->profile, $image);

        $this->assertThrows(
            fn () => $this->dispatch(new DeleteToolkitImageCommand($image->id)),
            ToolkitRefused::class,
            $this->profile->name,
        );

        $this->dispatch(new UpdateProfileCommand($this->profile->id, UpdateProfileData::new(toolkitImageId: '')));
        $this->dispatch(new DeleteToolkitImageCommand($image->id));

        $this->assertTrue(ToolkitImage::query()->whereKey($image->id)->doesntExist());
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

    public function test_the_build_agents_start_on_stays_when_other_builds_of_the_image_are_newer(): void
    {
        $image = $this->pickBuiltImage($this->profile, ['demo-kit']);
        $started = $this->imageFor()->get();
        $build = DriverImage::query()->where('image_digest', $started->imageDigest)->sole();

        $this->assertSame($this->storedImage($image)->buildNameOn('claude'), $build->name->get());

        $this->addNewerBuildsOf($build);
        $this->travel(1)->days();

        $this->app->call(ReplacedImageCleaner::class);

        $this->assertContains($started->imageDigest, $this->docker()->heldImages);
    }

    public function test_only_the_newest_good_build_stays_protected_once_the_agent_image_changed(): void
    {
        $image = $this->pickBuiltImage($this->profile, ['demo-kit']);
        $old = $this->imageFor()->get()->imageDigest;

        $this->changeAgentImage($image);
        $this->buildImage($image);

        $new = $this->imageFor()->get()->imageDigest;

        $this->assertNotSame($old, $new);
        $this->assertSame([$new], $this->source()->protectedImages([$old, $new]));

        $this->docker()->heldImages = array_diff($this->docker()->heldImages, [$new]);

        $this->assertSame([$old], $this->source()->protectedImages([$old, $new]));
    }

    public function test_the_builds_of_a_deleted_image_go(): void
    {
        $image = $this->createImage('Web tools', ['demo-kit']);

        $this->buildImage($image);

        $name = $this->storedImage($image)->buildNameOn('claude');
        // One of what the lines made, and one with the protected files laid over it.
        $builds = DriverImage::query()->where('name', $name)->get();
        $this->assertCount(2, $builds);

        $this->dispatch(new DeleteToolkitImageCommand($image->id));
        $this->travel(1)->days();

        $this->app->call(ReplacedImageCleaner::class);

        foreach ($builds as $build) {
            $this->assertTrue($build->refresh()->status->is(DriverImageStatus::Removed));
        }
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

    public function test_the_source_offers_the_last_good_build_for_an_existing_session(): void
    {
        $image = $this->pickBuiltImage($this->profile, ['both-kit']);

        $first = $this->imageFor();

        $this->changeToolkits($image, ['demo-kit']);
        $this->assertEquals($first, $this->imageFor($first));

        $this->buildImage($image);

        $this->assertNotSame($first->get()->imageDigest, $this->imageFor($first)->get()->imageDigest);
        $this->assertSame(['demo'], $this->imageFor($first)->get()->commands);
    }

    public function test_a_new_profile_image_without_a_good_build_keeps_the_session_on_its_previous_image(): void
    {
        $this->pickBuiltImage($this->profile, ['demo-kit']);
        $first = $this->imageFor();

        $this->holdBuilds();
        $this->pickBuiltImage($this->profile, ['both-kit']);

        $this->assertEquals($first, $this->imageFor($first));
    }

    public function test_a_profile_image_can_offer_its_last_good_build_while_a_new_provider_build_is_pending(): void
    {
        $this->pickBuiltImage($this->profile, ['demo-kit']);
        $previous = $this->imageFor();
        $image = $this->pickBuiltImage($this->profile, ['both-kit']);
        $good = $this->imageFor()->get();
        $providerImage = $this->buildsOfImage($image)->sole()->target->providerImage;

        Queue::fake([ObserveToolkitTarget::class]);

        $this->docker()->heldImages = array_diff($this->docker()->heldImages, [$providerImage]);

        $this->assertSame($good->imageDigest, $this->imageFor($previous)->get()->imageDigest);
        Queue::assertPushed(ObserveToolkitTarget::class);
    }

    public function test_the_explicit_agent_image_takes_precedence_after_the_profile_changes_image(): void
    {
        $explicit = $this->pickBuiltImage($this->profile, ['demo-kit']);
        $first = $this->imageFor();

        $this->domain(ToolkitsApi::class)->chooseImageFor($this->agent->actorId(), $explicit->id);
        $this->pickBuiltImage($this->profile, ['both-kit']);

        $this->assertEquals($first, $this->imageFor($first));
        $this->assertEquals($first, $this->imageFor());
    }

    public function test_the_source_names_the_profiles_and_drivers_that_picked_an_image(): void
    {
        $image = $this->createImage('Shared');

        $this->pick($this->profile, $image);
        $this->pick($this->profile(['name' => 'Another']), $image);

        $source = $this->app->make(ProfileToolkitChoiceSource::class);

        $this->assertSame(['Another', $this->profile->name], $source->usersOfImages([$image->id])[$image->id]);
        $this->assertSame([$image->id => ['claude']], $source->driversOfImages([$image->id]));
        $this->assertSame($image->id, $source->imageOfActor($this->agent->actorId())->get());
    }

    public function test_the_source_names_the_profiles_of_many_images_at_once_and_leaves_an_unpicked_image_empty(): void
    {
        $picked = $this->createImage('Picked');
        $unpicked = $this->createImage('Unpicked');

        $this->pick($this->profile, $picked);

        $source = $this->app->make(ProfileToolkitChoiceSource::class);

        $this->assertSame(
            [$picked->id => [$this->profile->name], $unpicked->id => []],
            $source->usersOfImages([$picked->id, $unpicked->id]),
        );
    }

    public function test_the_source_names_the_drivers_of_many_images_at_once_each_driver_once(): void
    {
        $shared = $this->createImage('Shared');
        $unpicked = $this->createImage('Unpicked');

        $this->pick($this->profile, $shared);
        $this->pick($this->profile(['name' => 'Another']), $shared);
        $this->pick($this->profile(['name' => 'Third', 'driver' => 'codex', 'model' => 'gpt-6-luna']), $shared);

        $drivers = $this->app->make(ProfileToolkitChoiceSource::class)->driversOfImages([$shared->id, $unpicked->id]);

        $this->assertEqualsCanonicalizing(['claude', 'codex'], $drivers[$shared->id]);
        $this->assertSame([], $drivers[$unpicked->id]);
    }

    public function test_a_hundred_picked_images_ask_for_the_profiles_and_builds_as_often_as_one(): void
    {
        $image = $this->pickBuiltImage($this->profile, ['demo-kit']);

        $used = $this->app->make(UsedToolkitImages::class);
        $lookups = fn (): array => [
            'profiles' => count($this->queriesOn('profiles', $used->missingImages(...))),
            'toolkit_builds' => count($this->queriesOn('toolkit_builds', $used->missingImages(...))),
        ];
        $one = $lookups();

        $this->seedPickingProfiles($this->seedCopiesOf($image, 99));

        $this->assertSame($one, $lookups());
        $this->assertSame([], $used->missingImages());
    }

    public function test_the_applied_toolkits_of_a_profile_become_a_ready_image_named_after_it_which_it_picks(): void
    {
        $digest = str_repeat('a', 64);

        $this->restoreToolkitSelections();
        $this->saveAppliedSelection($digest);

        $migration = require base_path(
            'domain/Profiles/database/migrations/2027_01_02_110000_move_toolkit_selections_to_images.php',
        );

        $migration->up();

        $source = $this->app->make(ProfileToolkitChoiceSource::class);
        $imageId = $source->imageOfActor($this->agent->actorId())->get();
        $image = $this->storedImageOf($imageId);

        $this->assertSame($this->profile->name, $image->name);
        $this->assertTrue($image->status->is(ImageStatus::Ready));
        $this->assertSame(['demo-kit', 'both-kit'], $image->toolkits);
        $this->assertSame(['demo-kit@1', 'both-kit@2'], $image->live_pins);
        $this->assertSame($image->live_pins, $image->build_pins);
        $this->assertSame(['demo-kit', 'both-kit', 'demo'], $image->live_keys);
        $this->assertSame($digest, $image->live_digest->get());
        $this->assertFalse($image->isChanged());
        $this->assertFalse(Schema::hasTable('toolkit_selections'));
    }

    /**
     * Has a copy of the profile pick each of the images.
     *
     * @param  list<ToolkitImage>  $images
     */
    #[WritesRecords('more profiles than a test has time to make through commands')]
    private function seedPickingProfiles(array $images): void
    {
        $profile = Profile::query()->findOrFail($this->profile->id);

        foreach ($images as $number => $image) {
            $copy = $profile->replicate();
            $copy->name = "Worker {$number}";
            $copy->number = $profile->number + $number + 1;
            $copy->toolkit_image_id = new Some($image->id);

            $copy->save();
        }
    }

    /**
     * Puts back the toolkit selections of a profile as they were before images, and takes away the profile's pick.
     */
    private function restoreToolkitSelections(): void
    {
        Schema::table('profiles', static function (Blueprint $table): void {
            $table->dropForeign(['toolkit_image_id']);
            $table->dropColumn('toolkit_image_id');
        });

        $migrations = [
            '2026_12_21_092000_create_toolkit_selections.php',
            '2026_12_21_093000_add_arrangement_to_toolkit_selections.php',
            '2026_12_22_089000_add_applied_digest_to_toolkit_selections.php',
            '2026_12_22_091000_drop_last_provider_from_toolkit_selections.php',
            '2026_12_24_170000_delete_toolkit_selections_with_their_profile.php',
        ];

        foreach ($migrations as $name) {
            $migration = require base_path("domain/Profiles/database/migrations/{$name}");

            $migration->up();
        }
    }

    /**
     * Saves the profile's selection with one applied Save of two toolkits, which its owner put in the other order.
     */
    #[WritesRecords('a choice in the tables of an older version')]
    private function saveAppliedSelection(string $digest): void
    {
        $selectionId = (string) Str::ulid();
        $manifest = ['chosen' => [['key' => 'both-kit', 'version' => 2], ['key' => 'demo-kit', 'version' => 1]]];

        DB::table('toolkit_selections')->insert([
            'id' => $selectionId,
            'profile_id' => $this->profile->id,
            'version' => 1,
            'applied_version' => 1,
            'applied_keys' => json_encode(['demo-kit', 'both-kit', 'demo']),
            'arrangement' => json_encode(['demo-kit', 'both-kit']),
            'applied_digest' => $digest,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('toolkit_choices')->insert([
            'id' => (string) Str::ulid(),
            'toolkit_selection_id' => $selectionId,
            'number' => 1,
            'profile_name' => $this->profile->name,
            'manifest' => json_encode($manifest),
            'digest' => $digest,
            'actor_id' => $this->agent->actorId(),
            'created_at' => now()->subDay(),
            'updated_at' => now()->subDay(),
        ]);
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

    /**
     * Has Docker hold a newer agent image under the tag of the one the image was built on, as an update does.
     */
    private function changeAgentImage(ToolkitImageResource $image): void
    {
        $providerImage = $this->buildsOfImage($image)->sole()->target->providerImage;

        foreach (array_keys($this->docker()->heldImages, $providerImage, true) as $tag) {
            $this->docker()->heldImages[$tag] = 'sha256:'.hash('sha256', "newer {$tag}");
        }

        $this->observeTarget('claude');
    }

    /**
     * Adds as many newer builds of the same image as are kept.
     */
    private function addNewerBuildsOf(DriverImage $build): void
    {
        foreach (range(1, DriverImage::KEPT_DEFAULT) as $number) {
            $newer = $build->replicate();

            $newer->content_key = hash('sha256', "newer {$number}");
            $newer->private_tag = "newer-{$number}";
            $newer->last_used_at = now()->addMinutes($number);

            $newer->save();
        }
    }
}
