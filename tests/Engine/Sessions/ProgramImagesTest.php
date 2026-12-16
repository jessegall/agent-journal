<?php

declare(strict_types=1);

namespace Tests\Engine\Sessions;

use App\Drivers\Contracts\LockedFileSource;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Drivers\Accounts\Providers\AccountProviderRegistry;
use App\Engine\Drivers\Contracts\ProviderImagePlanner;
use App\Engine\Sessions\Dto\ImageChange;
use App\Engine\Sessions\Enums\ImageOperation;
use App\Engine\Sessions\Enums\ProgramImageState;
use App\Engine\Sessions\Exceptions\ProgramImageInterrupted;
use App\Engine\Sessions\Models\ProgramImage;
use App\Engine\Sessions\ProgramImages;
use App\Engine\Settings\InstallationId;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Override;
use PhpOption\None;
use Tests\Drivers\SeenDocker;
use Tests\Drivers\SeenDownloads;

#[EngineTest(ProgramImages::class)]
final class ProgramImagesTest extends EngineTestCase
{
    private SeenDocker $docker;

    public function test_a_second_start_reuses_the_published_image_and_builds_nothing(): void
    {
        $images = $this->app->make(ProgramImages::class);
        $claude = $this->app->make(AccountProviderRegistry::class)->of('claude');

        $first = $images->providerImage($claude);
        $second = $images->providerImage($claude);

        $this->assertSame($first->reference, $second->reference);
        $this->assertCount(1, $this->docker->builtImages);
    }

    public function test_a_restart_finds_the_image_by_its_recorded_id(): void
    {
        $claude = $this->app->make(AccountProviderRegistry::class)->of('claude');
        $built = $this->app->make(ProgramImages::class)->providerImage($claude);

        $this->app->forgetInstance(ProgramImages::class);

        $found = $this->app->make(ProgramImages::class)->existingProviderImage($claude);

        $this->assertSame($built->reference, $found->get()->reference);
    }

    public function test_a_published_tag_that_points_at_other_bytes_is_not_used(): void
    {
        $images = $this->app->make(ProgramImages::class);
        $claude = $this->app->make(AccountProviderRegistry::class)->of('claude');

        $first = $images->providerImage($claude);
        $tag = $this->docker->builtImages[0]->name();

        $this->docker->heldImages[$tag] = 'sha256:other-bytes';

        $second = $images->providerImage($claude);

        $this->assertNotSame($first->reference, $second->reference);
        $this->assertCount(2, $this->docker->builtImages);
        $this->assertSame(ProgramImageState::Retired, ProgramImage::query()->withTag($tag)->firstOrFail()->state);
    }

    public function test_a_build_that_lost_its_lock_publishes_nothing(): void
    {
        $images = $this->app->make(ProgramImages::class);
        $claude = $this->app->make(AccountProviderRegistry::class)->of('claude');
        $plan = $this->app->make(ProviderImagePlanner::class)->plan($claude);
        $lockName = $this->lockNameOf($plan->key);

        $this->assertThrows(
            fn () => $images->obtain($plan, CarbonImmutable::now()->addMinutes(5), static fn () => Cache::lock($lockName)->forceRelease(), static function (): void {}),
            ProgramImageInterrupted::class,
        );

        $this->assertTrue(ProgramImage::query()->winnerFor($this->lookup($plan->key))->option()->isEmpty());
    }

    public function test_a_finished_image_is_used_while_a_lost_worker_still_holds_the_lock_of_its_key(): void
    {
        $images = $this->app->make(ProgramImages::class);
        $claude = $this->app->make(AccountProviderRegistry::class)->of('claude');
        $plan = $this->app->make(ProviderImagePlanner::class)->plan($claude);
        $first = $images->providerImage($claude);

        $this->assertTrue(Cache::lock($this->lockNameOf($plan->key), 1800)->get());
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
        $this->app->instance(LockedFileSource::class, new SeenDownloads());
    }

    /**
     * The name of the lock a build of the key holds.
     */
    private function lockNameOf(string $key): string
    {
        $machine = $this->docker->imageMachine();
        $installation = $this->app->make(InstallationId::class)->value();

        return "program-image:{$installation}:{$machine->id}:{$machine->platform()}:{$key}";
    }

    /**
     * The change that only names the key on this installation and machine.
     */
    private function lookup(string $key): ImageChange
    {
        $machine = $this->docker->imageMachine();

        return ImageChange::from([
            'operation' => ImageOperation::Hold,
            'installation' => $this->app->make(InstallationId::class)->value(),
            'machine' => $machine->id,
            'platform' => $machine->platform(),
            'key' => $key,
            'tag' => '',
            'generation' => 1,
            'ownerHash' => '',
            'expiresAt' => CarbonImmutable::now(),
            'imageDigest' => None::create(),
            'useKey' => None::create(),
        ]);
    }
}
