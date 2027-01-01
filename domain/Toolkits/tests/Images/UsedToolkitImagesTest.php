<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Images;

use App\Drivers\Contracts\LockedFileSource;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Contracts\ProviderImageDescriber;
use App\Engine\Drivers\Data\DriverImageData;
use Domain\Toolkits\Commands\ApproveImageProposal\ApproveImageProposalCommand;
use Domain\Toolkits\Commands\ChooseAgentImage\ChooseAgentImageCommand;
use Domain\Toolkits\Enums\ImageStatus;
use Domain\Toolkits\Images\UsedToolkitImages;
use Domain\Toolkits\Jobs\RequestLiveImageBuilds;
use Domain\Toolkits\Jobs\RunToolkitBuild;
use Domain\Toolkits\Models\ToolkitBuild;
use Domain\Toolkits\Models\ToolkitImageProposal;
use Domain\Toolkits\Resources\ToolkitImageResource;
use Domain\Toolkits\Support\OutdatedImageGauge;
use Domain\Toolkits\Support\OutdatedImages;
use Domain\Toolkits\Tests\Support\ProposesImageTools;
use Domain\Toolkits\Tests\Support\RequestsToolkitBuilds;
use Domain\Toolkits\Tests\Support\UnsealsBuilds;
use Domain\Toolkits\Tests\Support\UsesTestCatalogues;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Override;
use Tests\Drivers\RenewedBaseDescriber;
use Tests\Drivers\SeenDocker;
use Tests\Drivers\SeenFileSource;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(UsedToolkitImages::class)]
final class UsedToolkitImagesTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use ProposesImageTools;
    use RequestsToolkitBuilds;
    use UnsealsBuilds;
    use UsesTestCatalogues;

    private SeenDocker $seen;

    public function test_an_image_an_agent_started_on_is_built_on_the_new_driver_image_here_and_now(): void
    {
        $image = $this->createImage('Search', ['demo-kit']);

        $this->buildImage($image);
        $this->dispatch(new ChooseAgentImageCommand($image->id, $this->newActor()->actorId()));

        // The workers that are up still run the release before, so nothing they would take may run by itself.
        Queue::fake([RequestLiveImageBuilds::class, RunToolkitBuild::class]);

        $this->renewTheBase();

        $this->assertSame(['Search'], $this->app->make(UsedToolkitImages::class)->missingImages());

        $this->app->make(UsedToolkitImages::class)->prepareImages();

        $this->assertSame([], $this->app->make(UsedToolkitImages::class)->missingImages());
    }

    public function test_an_image_of_a_version_before_seals_gets_its_seal_here_and_now(): void
    {
        $this->pickedImage();
        $before = $this->publishedImages();
        $this->unsealBuilds();

        $used = $this->app->make(UsedToolkitImages::class);

        $this->assertNotSame([], $used->missingImages());

        $used->prepareImages();

        $this->assertSame([], $used->missingImages());
        $this->assertEquals($before, $this->publishedImages());
    }

    public function test_an_image_on_a_provider_image_without_one_of_the_files_of_today_is_sealed_without_it(): void
    {
        $this->pickedImage();
        $this->unsealBuilds();
        $this->seen->lackedPaths = ['/usr/local/bin/journal-hook-check'];
        $built = count($this->seen->builtImages);

        $this->app->make(UsedToolkitImages::class)->prepareImages();

        $this->assertCount($built, $this->seen->builtImages);

        foreach ($this->publishedImages() as $image) {
            $paths = $image->sealPaths->get();

            $this->assertFalse($image->lacksSeal());
            $this->assertNotContains('/usr/local/bin/journal-hook-check', $paths->restored);
            $this->assertContains('/usr/local/bin/journal-hook-check', $paths->watched);
        }
    }

    #[WritesRecords('a seal as an earlier way of reading kept it, which no command can make')]
    public function test_an_image_sealed_by_an_earlier_way_of_reading_is_sealed_again(): void
    {
        $this->pickedImage();

        foreach (ToolkitBuild::query()->published()->get() as $build) {
            $build->attempts()->update(['seal_paths' => '{"restored":[],"watched":[],"folders":[],"reading":"1"}']);
        }

        foreach ($this->publishedImages() as $image) {
            $this->assertTrue($image->lacksSeal());
        }

        $this->app->make(UsedToolkitImages::class)->prepareImages();

        foreach ($this->publishedImages() as $image) {
            $this->assertFalse($image->lacksSeal());
        }
    }

    public function test_an_image_of_before_that_differs_from_its_provider_image_gets_a_layer_of_its_own(): void
    {
        $this->pickedImage();
        $before = $this->publishedImages();
        $this->unsealBuilds();

        foreach ($before as $image) {
            $this->seen->imageVariables[$image->imageDigest] = ['LD_PRELOAD=/opt/other'];
        }

        // The stand-in changes an image under the same id, which Docker never does, so what was read of it goes.
        Cache::flush();
        $this->observeTarget('claude');

        $this->app->make(UsedToolkitImages::class)->prepareImages();

        foreach ($this->publishedImages() as $buildId => $image) {
            $this->assertFalse($image->lacksSeal());
            $this->assertNotSame($before[$buildId]->imageDigest, $image->imageDigest);
        }
    }

    public function test_an_image_of_before_that_names_its_user_gets_a_layer_that_numbers_it(): void
    {
        $this->pickedImage();
        $before = $this->publishedImages();
        $this->unsealBuilds();

        foreach ($before as $image) {
            $this->seen->imageUsers[$image->imageDigest] = 'agent';
        }

        $this->app->make(UsedToolkitImages::class)->prepareImages();

        foreach ($this->publishedImages() as $buildId => $image) {
            $this->assertNotSame($before[$buildId]->imageDigest, $image->imageDigest);
        }
    }

    public function test_an_earlier_image_that_waits_for_a_yes_stops_no_update(): void
    {
        $this->importCatalogue('two-steps');
        $this->storeLinesOfTheAgentUnderApproval($this->createImage('Web tools'));
        $this->unsealBuilds();
        Queue::fake([RequestLiveImageBuilds::class]);
        $this->renewTheBase();
        $this->seen->output = $this->versionOfClaude();

        $this->app->make(UsedToolkitImages::class)->prepareImages();

        $this->assertSame([], $this->app->make(OutdatedImages::class)->ids());
    }

    public function test_an_image_whose_build_is_refused_stops_nothing_and_the_others_are_built(): void
    {
        $this->importCatalogue('two-steps');
        $web = $this->createImage('Web tools');
        $this->storeLinesOfTheAgentUnderApproval($web);
        $this->pickedImage();
        $this->renewTheBase();

        $this->app->make(UsedToolkitImages::class)->prepareImages();

        $this->assertSame(['Web tools'], $this->app->make(UsedToolkitImages::class)->missingImages());
        $this->assertTrue(ToolkitImageProposal::query()->exists());
    }

    public function test_an_image_kept_in_place_of_one_that_fails_gets_its_seal_too(): void
    {
        $this->pickedImage();
        $this->unsealBuilds();
        $this->renewTheBase();
        $this->seen->output = $this->versionOfClaude();
        $this->seen->failsBuilds = true;

        $this->app->make(UsedToolkitImages::class)->prepareImages();

        foreach ($this->publishedImages() as $image) {
            $this->assertFalse($image->lacksSeal());
        }
    }

    public function test_a_round_before_the_database_is_ready_builds_nothing_and_the_next_one_does(): void
    {
        $this->pickedImage();
        $this->renewTheBase();
        $built = count($this->seen->builtImages);

        DB::beginTransaction();
        Schema::table('toolkit_attempts', static fn (Blueprint $table) => $table->dropColumn('seal_digest'));

        $this->assertThrows(
            fn () => $this->app->make(UsedToolkitImages::class)->prepareImages(),
            QueryException::class,
        );
        DB::rollBack();

        $this->assertCount($built, $this->seen->builtImages);

        $this->app->make(UsedToolkitImages::class)->prepareImages();

        $this->assertSame([], $this->app->make(UsedToolkitImages::class)->missingImages());
    }

    public function test_a_build_whose_image_is_gone_is_left_alone_and_nothing_is_built_for_it(): void
    {
        $this->pickedImage();
        $this->unsealBuilds();

        foreach ($this->publishedImages() as $image) {
            $this->seen->heldImages = array_diff($this->seen->heldImages, [$image->imageDigest]);
        }

        $this->seen->failsBuilds = true;
        $built = count($this->seen->builtImages);

        $this->app->make(UsedToolkitImages::class)->prepareImages();

        $this->assertCount($built, $this->seen->builtImages);
    }

    public function test_an_image_that_cannot_be_sealed_and_fails_to_build_anew_stops_nothing(): void
    {
        $this->pickedImage();
        $this->unsealBuilds();

        foreach ($this->publishedImages() as $image) {
            $this->seen->imageVariables[$image->imageDigest] = ['HTTP_PROXY=http://proxy.example'];
        }

        Cache::flush();
        $this->observeTarget('claude');
        $this->seen->changesStart = true;
        $this->seen->failsBuilds = true;

        $this->app->make(UsedToolkitImages::class)->prepareImages();

        $this->assertSame([], $this->publishedImages());
    }

    public function test_an_image_no_record_picked_and_no_agent_started_on_waits_for_its_first_use(): void
    {
        $this->buildImage($this->createImage('Search', ['demo-kit']));

        Queue::fake([RequestLiveImageBuilds::class]);

        $this->renewTheBase();

        $this->assertSame([], $this->app->make(UsedToolkitImages::class)->missingImages());
    }

    public function test_the_builds_of_a_hundred_used_images_that_share_them_are_read_as_often_as_those_of_one(): void
    {
        $image = $this->useImage('Search');

        $used = $this->app->make(UsedToolkitImages::class);
        $one = count($this->queriesOn('toolkit_builds', $used->missingImages(...)));

        $this->seedPickedCopiesOf($image, 99);

        $many = count($this->queriesOn('toolkit_builds', $used->missingImages(...)));

        $this->assertSame([], $used->missingImages());
        $this->assertSame($one, $many);
    }

    public function test_a_build_that_fails_keeps_the_present_image_when_it_still_fits(): void
    {
        $image = $this->pickedImage();

        $this->renewTheBase();
        $this->seen->output = $this->versionOfClaude();
        $this->seen->failsBuilds = true;

        $this->app->make(UsedToolkitImages::class)->prepareImages();

        $this->assertTrue($this->storedImage($image)->status->is(ImageStatus::Ready));
        $this->assertSame([], $this->app->make(OutdatedImages::class)->ids());
    }

    public function test_a_build_that_fails_without_a_fitting_image_says_it_needs_a_new_build(): void
    {
        $image = $this->pickedImage();

        $this->renewTheBase();
        $this->seen->output = '0.0.1';
        $this->seen->failsBuilds = true;

        $this->app->make(UsedToolkitImages::class)->prepareImages();

        $this->assertTrue($this->storedImage($image)->status->is(ImageStatus::Failed));
        $this->assertEquals(1, $this->app->make(OutdatedImageGauge::class)->read()->get()->value);
    }

    /**
     * The published image of each build, by the build's id.
     *
     * @return array<string, DriverImageData>
     */
    private function publishedImages(): array
    {
        $images = [];

        foreach (ToolkitBuild::query()->published()->get() as $build) {
            $images[$build->id] = $build->publishedImage()->get();
        }

        return $images;
    }

    /**
     * Builds the image with lines of an agent and has an agent start on it, then takes their approval away.
     */
    #[WritesRecords('Lines of agents were saved without a proposal before approval was asked.')]
    private function storeLinesOfTheAgentUnderApproval(ToolkitImageResource $image): void
    {
        $proposal = $this->propose($this->agentActor(), $image);

        $this->dispatch(new ApproveImageProposalCommand($proposal->id));
        $this->buildImage($image);
        $this->dispatch(new ChooseAgentImageCommand($image->id, $this->newActor()->actorId()));

        ToolkitImageProposal::query()->delete();
    }

    /**
     * A built image an agent started on, with nothing queued for the workers after that.
     */
    private function pickedImage(): ToolkitImageResource
    {
        $image = $this->createImage('Search', ['demo-kit']);

        $this->buildImage($image);
        $this->dispatch(new ChooseAgentImageCommand($image->id, $this->newActor()->actorId()));

        Queue::fake([RequestLiveImageBuilds::class]);

        return $image;
    }

    /**
     * Builds an image with the name and has an agent start on it.
     */
    private function useImage(string $name): ToolkitImageResource
    {
        $image = $this->createImage($name, ['demo-kit']);

        $this->buildImage($image);
        $this->dispatch(new ChooseAgentImageCommand($image->id, $this->newActor()->actorId()));

        return $image;
    }

    /**
     * Copies the built image and has an agent start on each copy.
     */
    #[WritesRecords('more started images than a test has time to make through commands')]
    private function seedPickedCopiesOf(ToolkitImageResource $image, int $count): void
    {
        $choice = $this->storedImage($image)->choices()->sole();

        foreach ($this->seedCopiesOf($image, $count) as $copy) {
            $picked = $choice->replicate();
            $picked->toolkit_image_id = $copy->id;
            $picked->actor_id = (string) Str::ulid();

            $picked->save();
        }
    }

    /**
     * The version the Claude driver's image is to have.
     */
    private function versionOfClaude(): string
    {
        $claude = $this->app->make(AccountProviderRegistry::class)->of('claude');

        return $this->app->make(ProviderImageDescriber::class)->versionOf($claude);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();

        $this->seen = new SeenDocker();

        $this->standIn();
        $this->importCatalogue('first');
        $this->observeTarget('claude');
    }

    /**
     * Has the release build the drivers' images on another base, so each gets a new image.
     */
    private function renewTheBase(): void
    {
        $describer = new RenewedBaseDescriber($this->app->make(ProviderImageDescriber::class));

        $this->app->instance(ProviderImageDescriber::class, $describer);
        $this->app->forgetScopedInstances();
        $this->standIn();

        $this->observeTarget('claude');
    }

    /**
     * Puts the seen Docker and file source in place of the real ones.
     */
    private function standIn(): void
    {
        $this->app->instance(DockerService::class, $this->seen);
        $this->app->instance(LockedFileSource::class, new SeenFileSource());
    }
}
