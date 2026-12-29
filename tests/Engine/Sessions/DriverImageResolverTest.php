<?php

declare(strict_types=1);

namespace Tests\Engine\Sessions;

use App\Drivers\Contracts\LockedFileSource;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Domains\ConnectionLock;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Contracts\ProviderImageDescriber;
use App\Engine\Drivers\Exceptions\DriverImagePreparing;
use App\Engine\Options\Some;
use App\Engine\Sessions\DriverImageResolver;
use App\Engine\Sessions\Enums\DriverImageStatus;
use App\Engine\Sessions\Models\DriverImage;
use App\Engine\Settings\InstallationId;
use Illuminate\Support\Facades\DB;
use Override;
use RuntimeException;
use Tests\Drivers\SeenDocker;
use Tests\Drivers\SeenFileSource;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DriverImageResolver::class)]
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

    public function test_of_two_that_need_an_image_at_once_one_builds_it_and_the_other_is_sent_away_at_once(): void
    {
        $images = $this->app->make(DriverImageResolver::class);
        $claude = $this->app->make(AccountProviderRegistry::class)->of('claude');
        $build = $this->buildOfAnotherWorker($claude);

        $this->assertThrows(static fn () => $images->providerImage($claude), DriverImagePreparing::class);
        $this->assertSame([], $this->docker->builtImages);

        $build->release();

        $images->providerImage($claude);

        $this->assertCount(1, $this->docker->builtImages);
    }

    public function test_an_image_whose_builder_died_halfway_is_built_by_the_next_that_asks(): void
    {
        $images = $this->app->make(DriverImageResolver::class);
        $claude = $this->app->make(AccountProviderRegistry::class)->of('claude');

        $this->buildOfAnotherWorker($claude);

        // The connection of a worker ends with the worker.
        DB::purge('worker');

        $images->providerImage($claude);

        $this->assertCount(1, $this->docker->builtImages);
    }

    public function test_a_build_its_receiver_ends_leaves_the_key_free_for_the_next_that_asks(): void
    {
        $images = $this->app->make(DriverImageResolver::class);
        $claude = $this->app->make(AccountProviderRegistry::class)->of('claude');
        $stopped = new RuntimeException('The worker has to stop.');
        $receive = static fn (): never => throw $stopped;

        $this->assertThrows(
            static fn () => $images->providerImage($claude, new Some($receive)),
            RuntimeException::class,
            $stopped->getMessage(),
        );

        $this->assertSame([], $this->docker->builtImages);

        $images->providerImage($claude);

        $this->assertCount(1, $this->docker->builtImages);
    }

    public function test_a_finished_image_is_used_while_another_worker_is_at_its_key(): void
    {
        $images = $this->app->make(DriverImageResolver::class);
        $claude = $this->app->make(AccountProviderRegistry::class)->of('claude');
        $first = $images->providerImage($claude);

        $this->buildOfAnotherWorker($claude);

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
     * What another worker, with a connection of its own, holds while it builds the image of the provider.
     */
    private function buildOfAnotherWorker(AccountProvider $provider): ConnectionLock
    {
        $definition = $this->app->make(ProviderImageDescriber::class)->definition($provider);
        $connection = DB::connectUsing('worker', config()->array('database.connections.pgsql'), force: true);
        $build = ConnectionLock::named($connection, $this->lockNameOf($definition->key));

        $this->assertTrue($build->tryAcquire());

        return $build;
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
}
