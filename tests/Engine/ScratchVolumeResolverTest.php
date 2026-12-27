<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Enums\VolumePurpose;
use App\Engine\Projects\Exceptions\StorageFormatRefused;
use App\Engine\Projects\Models\ScratchVolume;
use App\Engine\Projects\ScratchVolumeResolver;
use App\Engine\Projects\StorageFormat;
use Override;
use Tests\Drivers\SeenDocker;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(ScratchVolumeResolver::class)]
final class ScratchVolumeResolverTest extends EngineTestCase
{
    /**
     * The id of the actor whose containers and volumes the tests make.
     */
    private string $actorId;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->actorId = $this->newActor()->actorId();
    }

    public function test_the_first_call_makes_the_actor_s_scratch_volume_and_the_second_gives_the_same(): void
    {
        $docker = new SeenDocker();

        $this->app->instance(DockerService::class, $docker);

        $store = $this->app->make(ScratchVolumeResolver::class);

        $first = $store->volumeOf($this->actorId);
        $second = $store->volumeOf($this->actorId);

        $this->assertSame($first, $second);
        $this->assertCount(1, $docker->volumes);
        $this->assertTrue($docker->volumes[0]->hasLabels(['journal.purpose' => VolumePurpose::Scratch->value]));
        $this->assertDatabaseCount('scratch_volumes', 1);
    }

    public function test_the_temporary_folder_has_one_lasting_volume_beside_the_scratch_one(): void
    {
        $docker = new SeenDocker();

        $this->app->instance(DockerService::class, $docker);

        $store = $this->app->make(ScratchVolumeResolver::class);

        $scratch = $store->volumeOf($this->actorId);
        $temporary = $store->temporaryVolumeOf($this->actorId);

        $this->assertNotSame($scratch, $temporary);
        $this->assertSame($temporary, $store->temporaryVolumeOf($this->actorId));
        $this->assertCount(2, $docker->volumes);
        $this->assertSame($this->actorId, $docker->volumes[1]->storageId()->get());
    }

    #[WritesRecords('files a newer version of the journal made')]
    public function test_a_scratch_volume_a_newer_version_made_is_neither_used_nor_made_again(): void
    {
        $docker = new SeenDocker();

        $this->app->instance(DockerService::class, $docker);

        $store = $this->app->make(ScratchVolumeResolver::class);

        $store->volumeOf($this->actorId);

        ScratchVolume::query()->update(['format' => StorageFormat::CURRENT + 1]);

        $this->expectExceptionObject(StorageFormatRefused::newer());

        $store->volumeOf($this->actorId);
    }
}
