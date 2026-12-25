<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use App\Engine\Docker\Data\VolumeInspectionData;
use App\Engine\Docker\Dto\VolumeInspection;
use App\Engine\Projects\Commands\ReserveScratchVolume\ReserveScratchVolumeCommand;
use Domain\Projects\Commands\DeleteUnusedVolumes\DeleteUnusedVolumesCommand;
use Domain\Projects\Commands\RecordUnusedVolumes\RecordUnusedVolumesCommand;
use Domain\Projects\Data\RecordUnusedVolumesData;
use Domain\Projects\Enums\VolumeFault;
use Domain\Projects\Events\UnusedVolumesDeleted;
use Domain\Projects\Jobs\RemakeableVolumeCleanup;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Support\Facades\Bus;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(DeleteUnusedVolumesCommand::class)]
final class DeleteUnusedVolumesTest extends EngineTestCase
{
    use SeedsStorage;

    private const string MADE_AT = '2026-12-09T09:24:16Z';

    public function test_every_unused_volume_goes_but_the_files_of_a_deleted_agent_and_what_another_journal_made(): void
    {
        $actor = $this->actor();
        $docker = $this->agentsDocker();
        $left = $this->volumeOfInstallation('journal-left');
        $scratch = $this->dispatch(new ReserveScratchVolumeCommand($actor->actorId()));

        $elsewhere = new VolumeInspection('journal-elsewhere', self::MADE_AT, ['journal.installation' => 'another']);

        $docker->volumes = [$left, $elsewhere];

        Bus::fake([RemakeableVolumeCleanup::class]);

        $data = RecordUnusedVolumesData::new([
            [
                'name' => 'journal-left',
                'fault' => VolumeFault::NotRecorded,
                'madeAt' => self::MADE_AT,
                'inspection' => VolumeInspectionData::fromVolumeInspection($left),
            ],
            [
                'name' => 'journal-files',
                'fault' => VolumeFault::AgentDeleted,
                'madeAt' => self::MADE_AT,
                'scratchVolumeId' => $scratch->id,
                'agentName' => 'Ada',
            ],
            [
                'name' => 'journal-elsewhere',
                'fault' => VolumeFault::OtherJournal,
                'madeAt' => self::MADE_AT,
                'inspection' => VolumeInspectionData::fromVolumeInspection($elsewhere),
            ],
        ]);

        $this->dispatch(new RecordUnusedVolumesCommand($data));
        $this->recordEvents();
        $this->dispatch(new DeleteUnusedVolumesCommand());

        $this->assertSame(['journal-left'], $docker->removedVolumes);
        $this->assertDatabaseMissing('unused_volumes', ['name' => 'journal-left']);
        $this->assertDatabaseHas('unused_volumes', ['name' => 'journal-files']);
        $this->assertDatabaseHas('unused_volumes', ['name' => 'journal-elsewhere']);
        $this->assertRaised(UnusedVolumesDeleted::class);
    }
}
