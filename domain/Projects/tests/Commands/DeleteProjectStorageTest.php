<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use App\Engine\Projects\Exceptions\StorageFormatRefused;
use App\Engine\Projects\StorageFormat;
use Domain\Projects\Commands\DeleteProjectStorage\DeleteProjectStorageCommand;
use Domain\Projects\Data\DeleteProjectStorageData;
use Domain\Projects\Data\StorageContentsData;
use Domain\Projects\Enums\ProjectStorageStatus;
use Domain\Projects\Enums\StorageOperationType;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Jobs\DeleteProjectVolume;
use Domain\Projects\Models\Project;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(DeleteProjectStorageCommand::class)]
final class DeleteProjectStorageTest extends EngineTestCase
{
    use SeedsStorage;

    private const string CONTENTS = "new 12 notes.txt\nstash 0 stash@{0} WIP on main\nfingerprint of-the-notes";

    public function test_a_copy_is_deleted_with_exactly_the_contents_its_owner_saw(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $docker = $this->agentsDocker();
        $copy = $this->readyCopy($project, $docker);
        $seen = StorageContentsData::fromPrinted(self::CONTENTS);

        $docker->output = self::CONTENTS;

        Bus::fake([DeleteProjectVolume::class]);

        $this->inspectFiles($project);

        $operation = $this->dispatch(new DeleteProjectStorageCommand($project->id, $copy->id, $this->agreedTo($seen)));
        $stored = Project::query()->findOrFail($project->id)->getOperation($operation->id);

        $this->assertSame(StorageOperationType::Delete, $stored->type);
        $this->assertSame($seen->fingerprint, $stored->agreed_files->get()->fingerprint);
        $this->assertSame(ProjectStorageStatus::Deleting, $copy->fresh()->status);
        Bus::assertDispatched(DeleteProjectVolume::class);
    }

    public function test_files_that_changed_since_the_owner_looked_stop_the_delete(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $docker = $this->agentsDocker();
        $copy = $this->readyCopy($project, $docker);
        $seen = StorageContentsData::fromPrinted(self::CONTENTS);

        $docker->output = "new 12 notes.txt\nnew 40 later.txt\nfingerprint of-more";

        $this->expectExceptionObject(ProjectRefused::filesChangedSinceLooked());

        $this->inspectFiles($project);

        try {
            $this->dispatch(new DeleteProjectStorageCommand($project->id, $copy->id, $this->agreedTo($seen)));
        } finally {
            $this->assertSame(ProjectStorageStatus::Ready, $copy->fresh()->status);
        }
    }

    public function test_a_connected_folder_is_never_deleted(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $folder = Project::query()->findOrFail($project->id)->getFolderStorage();

        $this->expectExceptionObject(ProjectRefused::storageNotDeletable());

        $this->dispatch(
            new DeleteProjectStorageCommand(
                $project->id,
                $folder->id,
                $this->agreedTo(StorageContentsData::fromPrinted('fingerprint of-nothing')),
            ),
        );
    }

    #[WritesRecords('files a newer version of the journal made')]
    public function test_a_copy_a_newer_version_made_is_never_deleted_and_says_to_update(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $copy = $this->readyCopy($project, $this->agentsDocker());

        DB::table('project_storage')->where('id', $copy->id)->update(['format' => StorageFormat::CURRENT + 1]);

        $this->expectExceptionObject(StorageFormatRefused::newer());

        $this->dispatch(
            new DeleteProjectStorageCommand(
                $project->id,
                $copy->id,
                $this->agreedTo(StorageContentsData::fromPrinted('fingerprint of-nothing')),
            ),
        );
    }

    /**
     * The values of a delete that agrees to lose the contents.
     */
    private function agreedTo(StorageContentsData $contents): DeleteProjectStorageData
    {
        return DeleteProjectStorageData::new($contents->fingerprint);
    }
}
