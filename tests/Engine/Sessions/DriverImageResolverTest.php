<?php

declare(strict_types=1);

namespace Tests\Engine\Sessions;

use App\Drivers\Contracts\LockedFileSource;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Contracts\ProviderImageDescriber;
use App\Engine\Options\None;
use App\Engine\Sessions\DriverImageResolver;
use App\Engine\Sessions\Dto\ImageChange;
use App\Engine\Sessions\Enums\DriverImageStatus;
use App\Engine\Sessions\Enums\ImageOperation;
use App\Engine\Sessions\Exceptions\DriverImageInterrupted;
use App\Engine\Sessions\Models\DriverImage;
use App\Engine\Settings\InstallationId;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Override;
use Tests\Drivers\SeenDocker;
use Tests\Drivers\SeenFileSource;

#[EngineTest(DriverImageResolver::class)]
final class DriverImageResolverTest extends EngineTestCase
{
    private SeenDocker $docker;

    public function test_a_second_start_reuses_the_published_image_and_builds_nothing(): void
    {
        $images = $this->app->make(DriverImageResolver::class);
        $claude = $this->app->make(AccountProviderRegistry::class)->of('claude');

        $first = $images->providerImage($claude);
        $second = $images->providerImage($claude);

        $this->assertSame($first->reference, $second->reference);
        $this->assertCount(1, $this->docker->builtImages);
    }

    public function test_a_restart_finds_the_image_by_its_recorded_id(): void
    {
        $claude = $this->app->make(AccountProviderRegistry::class)->of('claude');
        $built = $this->app->make(DriverImageResolver::class)->providerImage($claude);

        $this->app->forgetInstance(DriverImageResolver::class);

        $found = $this->app->make(DriverImageResolver::class)->existingProviderImage($claude);

        $this->assertSame($built->reference, $found->get()->reference);
    }

    public function test_a_published_tag_that_points_at_different_bytes_is_not_used(): void
    {
        $images = $this->app->make(DriverImageResolver::class);
        $claude = $this->app->make(AccountProviderRegistry::class)->of('claude');

        $first = $images->providerImage($claude);
        $tag = $this->docker->builtImages[0]->name();

        $this->docker->heldImages[$tag] = 'sha256:other-bytes';

        $second = $images->providerImage($claude);

        $this->assertNotSame($first->reference, $second->reference);
        $this->assertCount(2, $this->docker->builtImages);
        $this->assertSame(DriverImageStatus::Retired, DriverImage::query()->withTag($tag)->firstOrFail()->status);
    }

    public function test_a_build_that_lost_its_lock_publishes_nothing(): void
    {
        $images = $this->app->make(DriverImageResolver::class);
        $claude = $this->app->make(AccountProviderRegistry::class)->of('claude');
        $definition = $this->app->make(ProviderImageDescriber::class)->definition($claude);
        $lockName = $this->lockNameOf($definition->key);

        $this->assertThrows(
            fn () => $images->obtain($definition, CarbonImmutable::now()->addMinutes(5), static fn () => Cache::lock($lockName)->forceRelease(), static function (): void {}),
            DriverImageInterrupted::class,
        );

        $this->assertTrue(DriverImage::query()->winnerFor($this->wantedChange($definition->key))->option()->isEmpty());
    }

    public function test_a_finished_image_is_used_while_a_lost_worker_still_holds_the_lock_of_its_key(): void
    {
        $images = $this->app->make(DriverImageResolver::class);
        $claude = $this->app->make(AccountProviderRegistry::class)->of('claude');
        $definition = $this->app->make(ProviderImageDescriber::class)->definition($claude);
        $first = $images->providerImage($claude);

        $this->assertTrue(Cache::lock($this->lockNameOf($definition->key), 1800)->get());
        $this->assertSame($first->reference, $images->providerImage($claude)->reference);
    }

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

    /**
     * The name of the lock a build of the key holds.
     */
    private function lockNameOf(string $key): string
    {
        $machine = $this->docker->imageMachine();
        $installation = $this->app->make(InstallationId::class)->value();

        return "driver-image:{$installation}:{$machine->id}:{$machine->platform()}:{$key}";
    }

    /**
     * The change that only names the key on this installation and machine.
     */
    private function wantedChange(string $key): ImageChange
    {
        $machine = $this->docker->imageMachine();
        $installation = $this->app->make(InstallationId::class)->value();

        return new ImageChange(
            operation: ImageOperation::Hold,
            installation: $installation,
            machine: $machine->id,
            platform: $machine->platform(),
            key: $key,
            generation: 1,
            expiresAt: CarbonImmutable::now(),
            imageDigest: new None(),
            useKey: new None(),
        );
    }
}
