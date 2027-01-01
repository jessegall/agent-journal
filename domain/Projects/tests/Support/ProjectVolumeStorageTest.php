<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Support;

use App\Engine\Docker\Data\VolumeInspectionData;
use App\Engine\Docker\Dto\VolumeInspection;
use App\Engine\Storage\Commands\ClearStorage\ClearStorageCommand;
use App\Engine\Storage\Enums\StorageKind;
use App\Engine\Storage\StorageReport;
use Domain\Projects\Commands\RecordUnusedVolumes\RecordUnusedVolumesCommand;
use Domain\Projects\Data\RecordUnusedVolumesData;
use Domain\Projects\Enums\VolumeFault;
use Domain\Projects\Jobs\RemakeableVolumeCleanup;
use Domain\Projects\Support\ProjectVolumeStorage;
use Illuminate\Support\Facades\Bus;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ProjectVolumeStorage::class)]
final class ProjectVolumeStorageTest extends EngineTestCase
{
    use SeedsStorage;

    private const string MADE_AT = '2026-12-09T09:24:16Z';

    public function test_clearing_removes_what_can_be_made_again_and_the_page_counts_what_stayed(): void
    {
        $this->actor();
        $this->readyProject();

        $docker = $this->agentsDocker();
        $left = $this->volumeOfInstallation('journal-left', ['journal.purpose' => 'restore-test']);
        $used = $this->volumeOfInstallation('journal-used', ['journal.purpose' => 'restore-test']);
        $docker->volumes = [$this->madeEarlier($left), $this->madeEarlier($used)];
        $docker->volumeSizes = ['journal-left' => 30, 'journal-used' => 7];
        $docker->refusedVolumes = ['journal-used'];

        Bus::fake([RemakeableVolumeCleanup::class]);
        $found = array_map($this->foundLeft(...), $docker->volumes);
        $this->dispatch(new RecordUnusedVolumesCommand(RecordUnusedVolumesData::new($found)));
        $this->travel(2)->days();

        $this->dispatch(new ClearStorageCommand(StorageKind::Volumes));

        $this->assertSame(['journal-left'], $docker->removedVolumes);
        $this->assertSame(7, $this->app->make(StorageReport::class)->bytesByKind()[StorageKind::Volumes->value]);
    }

    private function madeEarlier(VolumeInspection $volume): VolumeInspection
    {
        return new VolumeInspection($volume->name, self::MADE_AT, $volume->labels);
    }

    /**
     * @return array<string, mixed>
     */
    private function foundLeft(VolumeInspection $volume): array
    {
        return [
            'name' => $volume->name,
            'fault' => VolumeFault::LeftAfterWork,
            'madeAt' => self::MADE_AT,
            'inspection' => VolumeInspectionData::fromVolumeInspection($volume),
        ];
    }
}
