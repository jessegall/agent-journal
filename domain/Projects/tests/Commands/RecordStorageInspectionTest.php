<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Commands\RecordStorageInspection\RecordStorageInspectionCommand;
use Domain\Projects\Data\RecordStorageInspectionData;
use Domain\Projects\Data\StorageInspectionData;
use Domain\Projects\Enums\ProjectStorageStatus;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Support\Str;

#[CommandTest(RecordStorageInspectionCommand::class)]
final class RecordStorageInspectionTest extends EngineTestCase
{
    use SeedsStorage;

    public function test_an_inspection_is_kept_and_one_of_a_storage_that_is_gone_changes_nothing(): void
    {
        $this->actor();

        $project = $this->projectIn('/projects/atlas');
        $folder = $project->getFolderStorage();
        $known = $this->inspectionOf($folder->id, $folder->generation, new Some(10), new Some(20));
        $gone = $this->inspectionOf((string) Str::ulid(), (string) Str::ulid(), None::create(), None::create());
        $data = RecordStorageInspectionData::new([$known, $gone]);

        $this->dispatch(new RecordStorageInspectionCommand($project->id, $data));

        $this->assertDatabaseCount('project_storage', 1);

        $this->assertDatabaseHas('project_storage', [
            'project_id' => $project->id,
            'status' => 'ready',
            'free_bytes' => 10,
        ]);
    }

    /**
     * What a check of the storage found.
     *
     * @param  string  $storageId
     * @param  string  $generation
     * @param  Option<int>  $free
     * @param  Option<int>  $total
     * @return StorageInspectionData
     */
    private function inspectionOf(
        string $storageId,
        string $generation,
        Option $free,
        Option $total,
    ): StorageInspectionData {
        return StorageInspectionData::from([
            'storageId' => $storageId,
            'generation' => $generation,
            'status' => ProjectStorageStatus::Ready,
            'freeBytes' => $free,
            'totalBytes' => $total,
        ]);
    }
}
