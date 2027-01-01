<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Images;

use App\Drivers\Contracts\LockedFileSource;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Contracts\ProviderImageDescriber;
use Domain\Toolkits\Commands\ChooseAgentImage\ChooseAgentImageCommand;
use Domain\Toolkits\Enums\ImageStatus;
use Domain\Toolkits\Images\UsedToolkitImages;
use Domain\Toolkits\Jobs\RequestLiveImageBuilds;
use Domain\Toolkits\Jobs\RunToolkitBuild;
use Domain\Toolkits\Resources\ToolkitImageResource;
use Domain\Toolkits\Support\OutdatedImageGauge;
use Domain\Toolkits\Support\OutdatedImages;
use Domain\Toolkits\Tests\Support\RequestsToolkitBuilds;
use Domain\Toolkits\Tests\Support\SeedsToolkitImages;
use Domain\Toolkits\Tests\Support\UsesTestCatalogues;
use Illuminate\Support\Facades\Queue;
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
    use RequestsToolkitBuilds;
    use SeedsToolkitImages;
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
