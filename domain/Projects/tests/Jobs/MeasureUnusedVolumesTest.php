<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Jobs;

use Domain\Projects\Jobs\MeasureUnusedVolumes;
use Domain\Projects\Models\UnusedVolume;
use Domain\Projects\Tests\Support\SeedsEarlierInstalls;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(MeasureUnusedVolumes::class)]
final class MeasureUnusedVolumesTest extends EngineTestCase
{
    use SeedsEarlierInstalls;
    use SeedsStorage;

    public function test_docker_measures_only_while_a_volume_has_no_size(): void
    {
        $this->actor();

        $docker = $this->agentsDocker();
        $docker->volumeSizes = ['journal-a1' => 500];

        $this->recordLeft(self::leftBy('first', 'journal-a1', 17));

        $docker->volumeSizes = ['journal-a1' => 900];

        $this->recordLeft(self::leftBy('first', 'journal-a1', 17));

        $this->assertSame(500, UnusedVolume::query()->sole()->size_bytes->get());
        $this->assertSame(1, $docker->volumeMeasurements);
    }

    public function test_an_inspection_is_followed_by_the_measuring(): void
    {
        $this->actor();
        $this->agentsDocker();

        Queue::fake([MeasureUnusedVolumes::class]);

        $this->recordLeft(self::leftBy('first', 'journal-a1', 17));

        Queue::assertPushed(MeasureUnusedVolumes::class);
    }
}
