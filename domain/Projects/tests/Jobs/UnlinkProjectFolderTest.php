<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Jobs;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Commands\CreateProjectBackup\CreateProjectBackupCommand;
use Domain\Projects\Commands\UnlinkProjectStorage\UnlinkProjectStorageCommand;
use Domain\Projects\Data\StorageStepResultData;
use Domain\Projects\Enums\ProjectStorageStatus;
use Domain\Projects\Enums\StorageOperationStatus;
use Domain\Projects\Jobs\BackUpProjectStorage;
use Domain\Projects\Jobs\ResumeStorageWork;
use Domain\Projects\Jobs\UnlinkProjectFolder;
use Domain\Projects\Models\Project;
use Domain\Projects\Tests\Support\EndsStorageWork;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Support\Facades\Bus;

#[Tests(UnlinkProjectFolder::class)]
final class UnlinkProjectFolderTest extends EngineTestCase
{
    use EndsStorageWork;
    use SeedsStorage;

    public function test_a_given_folder_is_taken_away_and_the_folder_goes_once_the_server_did(): void
    {
        $exports = $this->exportsFolder();
        $project = $this->project();
        $storage = $project->getFolderStorage();

        file_put_contents("{$exports}/bound.list", "{$storage->id} /srv/work/atlas\n");

        $this->unlink($project);

        $needle = implode(' ', [
            'take',
            $storage->id,
        ]);

        $haystack = (string) file_get_contents("{$exports}/request.{$storage->id}");

        $this->assertStringContainsString($needle, $haystack);

        $this->assertNotNull($storage->fresh());

        file_put_contents("{$exports}/bound.list", '');

        $this->app->make(Dispatcher::class)->dispatchSync(new ResumeStorageWork());

        $this->assertNull($storage->fresh());
        $this->assertDirectoryExists($exports);
    }

    public function test_a_folder_the_server_never_gave_goes_at_once(): void
    {
        $this->exportsFolder();

        $project = $this->project();
        $storage = $project->getFolderStorage();

        $this->unlink($project);

        $this->assertNull($storage->fresh());
    }

    public function test_an_unlink_during_a_backup_waits_for_it_and_then_the_folder_goes(): void
    {
        $this->actor();

        $this->exportsFolder();

        $project = $this->readyProject();
        $storage = $project->getFolderStorage();

        Bus::fake([BackUpProjectStorage::class]);

        $this->dispatch(new CreateProjectBackupCommand($project->id));

        $backup = $project->allOperations()->first();

        $this->unlink($project);
        $this->unlink($project);

        $this->assertSame(ProjectStorageStatus::Unlinking, $storage->fresh()->status);
        $this->assertCount(2, $project->allOperations());

        $this->recordWork($project->id, $backup->id, StorageOperationStatus::Done, StorageStepResultData::nothing());

        $this->app->make(Dispatcher::class)->dispatchSync(new ResumeStorageWork());

        $this->assertNull($storage->fresh());
    }

    /**
     * A project with a folder on the server.
     */
    private function project(): Project
    {
        $this->actor();

        return $this->projectIn('/srv/work/atlas');
    }

    /**
     * Unlinks the project's folder; its work runs at once.
     */
    private function unlink(Project $project): void
    {
        $storage = $project->getFolderStorage();

        $this->dispatch(new UnlinkProjectStorageCommand($project->id, $storage->id));
    }
}
