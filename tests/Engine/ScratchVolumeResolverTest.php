<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Enums\VolumePurpose;
use App\Engine\Projects\ScratchVolumeResolver;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use Tests\Drivers\SeenDocker;

#[EngineTest(ScratchVolumeResolver::class)]
final class ScratchVolumeResolverTest extends EngineTestCase
{
    private const string ACTOR = '01JACTORAAAAAAAAAAAAAAAAAA';

    public function test_the_first_call_makes_the_actor_s_scratch_volume_and_the_second_gives_the_same(): void
    {
        $docker = new SeenDocker();

        $this->app->instance(DockerService::class, $docker);

        $store = $this->app->make(ScratchVolumeResolver::class);

        $first = $store->volumeOf(self::ACTOR);
        $second = $store->volumeOf(self::ACTOR);

        $this->assertSame($first, $second);
        $this->assertCount(1, $docker->volumes);
        $this->assertTrue($docker->volumes[0]->hasLabels(['journal.purpose' => VolumePurpose::Scratch->value]));
        $this->assertDatabaseCount('scratch_volumes', 1);
    }
}
