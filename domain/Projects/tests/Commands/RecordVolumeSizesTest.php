<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use App\Engine\Options\ClearableOption;
use Domain\Projects\Commands\RecordVolumeSizes\RecordVolumeSizesCommand;
use Domain\Projects\Data\RecordVolumeSizesData;
use Domain\Projects\Events\UnusedVolumesMeasured;
use Domain\Projects\Models\UnusedVolume;
use Domain\Projects\Tests\Support\SeedsEarlierInstalls;
use Domain\Projects\Tests\Support\SeedsStorage;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(RecordVolumeSizesCommand::class)]
final class RecordVolumeSizesTest extends EngineTestCase
{
    use SeedsEarlierInstalls;
    use SeedsStorage;

    public function test_a_volume_gets_the_size_that_was_measured_and_keeps_it(): void
    {
        $this->actor();
        $this->agentsDocker();

        $this->recordLeft(self::leftBy('first', 'journal-a1', 17), self::leftBy('first', 'journal-a2', 20));
        $this->recordEvents();

        $this->recordSizes([
            'journal-a1' => 500,
            'journal-of-nobody' => 7,
        ]);
        $this->recordSizes(['journal-a1' => 900]);

        $this->assertSame(500, $this->sizeOf('journal-a1')->get());
        $this->assertTrue($this->sizeOf('journal-a2')->isEmpty());
        $this->assertRaised(UnusedVolumesMeasured::class);
    }

    /**
     * Records the bytes of each volume, by its name.
     *
     * @param  array<string, int>  $sizes
     */
    private function recordSizes(array $sizes): void
    {
        $this->dispatch(new RecordVolumeSizesCommand(RecordVolumeSizesData::new($sizes)));
    }

    /**
     * The size the volume has now.
     *
     * @param  string  $name
     * @return ClearableOption<int>
     */
    private function sizeOf(string $name): ClearableOption
    {
        return UnusedVolume::query()->named($name)->sole()->size_bytes;
    }
}
