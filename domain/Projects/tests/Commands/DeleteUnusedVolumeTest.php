<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use App\Engine\Docker\Data\VolumeInspectionData;
use App\Engine\Docker\Dto\VolumeInspection;
use Domain\Projects\Commands\DeleteUnusedVolume\DeleteUnusedVolumeCommand;
use Domain\Projects\Commands\RecordUnusedVolumes\RecordUnusedVolumesCommand;
use Domain\Projects\Data\RecordUnusedVolumesData;
use Domain\Projects\Enums\VolumeFault;
use Domain\Projects\Models\UnusedVolume;
use Domain\Projects\Tests\Support\SeedsStorage;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(DeleteUnusedVolumeCommand::class)]
final class DeleteUnusedVolumeTest extends EngineTestCase
{
    use SeedsStorage;

    public function test_one_volume_of_another_journal_goes_and_the_others_stay(): void
    {
        $this->actor();

        $docker = $this->agentsDocker();
        $volumes = array_map(self::volumeOfOther(...), ['journal-first', 'journal-second']);
        $docker->volumes = $volumes;

        $this->dispatch(new RecordUnusedVolumesCommand(RecordUnusedVolumesData::new(array_map(
            static fn (VolumeInspection $volume): array => [
                'name' => $volume->name,
                'fault' => VolumeFault::OtherJournal,
                'madeAt' => $volume->createdAt,
                'inspection' => VolumeInspectionData::fromVolumeInspection($volume),
            ],
            $volumes,
        ))));

        $first = UnusedVolume::query()->named('journal-first')->sole();

        $this->dispatch(new DeleteUnusedVolumeCommand($first->id));

        $this->assertSame(['journal-first'], $docker->removedVolumes);
        $this->assertSame(['journal-second'], UnusedVolume::query()->pluck('name')->all());
    }

    /**
     * A volume that carries the label of another installation.
     */
    private static function volumeOfOther(string $name): VolumeInspection
    {
        return new VolumeInspection($name, '2026-12-09T09:24:16Z', ['journal.installation' => 'another']);
    }
}
