<?php

declare(strict_types=1);

namespace Tests\Engine\Sessions;

use App\Drivers\Contracts\LockedFileSource;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Contracts\ProviderImageDescriber;
use App\Engine\Sessions\DriverImageResolver;
use App\Engine\Sessions\Dto\ImageDefinition;
use App\Engine\Sessions\Enums\DriverImageStatus;
use App\Engine\Sessions\IdleImageCleaner;
use App\Engine\Sessions\Models\DriverImage;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Override;
use Tests\Drivers\SeenDocker;
use Tests\Drivers\SeenFileSource;
use Tests\Support\Attributes\EngineTest;
use Tests\Support\EngineTestCase;

#[EngineTest(IdleImageCleaner::class)]
final class IdleImageCleanerTest extends EngineTestCase
{
    private SeenDocker $docker;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->docker = new SeenDocker();

        $this->app->instance(DockerService::class, $this->docker);
        $this->app->instance(LockedFileSource::class, new SeenFileSource());
    }

    public function test_an_image_goes_after_a_week_without_use_and_its_removal_is_kept(): void
    {
        $image = $this->builtImage('old');

        $this->travel(6)->days();
        $this->clean();

        $this->assertArrayHasKey($image->private_tag, $this->docker->heldImages);

        $this->travel(2)->days();
        $this->clean();

        $this->assertArrayNotHasKey($image->private_tag, $this->docker->heldImages);
        $this->assertTrue($image->refresh()->status->is(DriverImageStatus::Removed));
        $this->assertTrue($image->removed_at->isDefined());
    }

    public function test_the_image_a_driver_runs_on_now_stays(): void
    {
        $image = $this->publishedImage($this->claudeDefinition());

        $this->travel(30)->days();
        $this->clean();

        $this->assertArrayHasKey($image->private_tag, $this->docker->heldImages);
    }

    public function test_the_image_of_a_stopped_container_stays(): void
    {
        $image = $this->builtImage('old');
        $container = $this->docker->startContainer(
            ContainerStart::shortLived($image->image_digest->get(), new EnvironmentVariableBag(), []),
        );

        $this->docker->endContainer($container->name);

        $this->travel(8)->days();
        $this->clean();

        $this->assertArrayHasKey($image->private_tag, $this->docker->heldImages);
    }

    public function test_an_image_whose_key_is_being_worked_on_stays(): void
    {
        $image = $this->builtImage('old');

        $this->travel(8)->days();

        $name = "driver-image:{$image->installation}:{$image->machine}:{$image->platform}:{$image->content_key}";

        $this->assertTrue(Cache::lock($name, 60)->get());

        $this->clean();

        $this->assertArrayHasKey($image->private_tag, $this->docker->heldImages);
    }

    /**
     * Runs the cleaner as the schedule does.
     */
    private function clean(): void
    {
        $this->app->call(IdleImageCleaner::class);
    }

    /**
     * An image of a key no driver has.
     */
    private function builtImage(string $key): DriverImage
    {
        $definition = ImageDefinition::of(hash('sha256', $key), '/', [], $this->claudeDefinition()->recipe);

        return $this->publishedImage($definition);
    }

    /**
     * The plan of the image Claude runs on now.
     */
    private function claudeDefinition(): ImageDefinition
    {
        $claude = $this->app->make(AccountProviderRegistry::class)->of('claude');

        return $this->app->make(ProviderImageDescriber::class)->definition($claude);
    }

    /**
     * The image of the plan, built and published.
     */
    private function publishedImage(ImageDefinition $definition): DriverImage
    {
        $this->app->make(DriverImageResolver::class)->obtain(
            $definition,
            CarbonImmutable::now()->addMinutes(5),
            static function (): void {},
            static function (): void {},
        );

        return DriverImage::query()->where('content_key', $definition->key)->sole();
    }
}
