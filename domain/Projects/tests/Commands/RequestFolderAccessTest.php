<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Commands\RequestFolderAccess\RequestFolderAccessCommand;
use Domain\Projects\Data\RequestFolderAccessData;
use Domain\Projects\Enums\ProjectLinkChoice;
use Domain\Projects\Enums\ProjectStorageStatus;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Jobs\InspectFolder;
use Domain\Projects\Tests\Support\ChoosesLinkActions;
use Domain\Projects\Tests\Support\SeedsLinks;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Support\Facades\Bus;

#[CommandTest(RequestFolderAccessCommand::class)]
final class RequestFolderAccessTest extends EngineTestCase
{
    private const string FOLDER = '/srv/work/atlas';

    use ChoosesLinkActions;
    use SeedsLinks;
    use SeedsStorage;

    public function test_the_folder_waits_for_access_and_the_server_gets_one_request(): void
    {
        $this->actor();

        $exports = $this->exportsFolder();
        $project = $this->projectIn('');
        $data = RequestFolderAccessData::from(['folder' => self::FOLDER]);

        $this->dispatch(new RequestFolderAccessCommand($project->id, $data));

        $storage = $project->allStorages()->sole();

        $this->assertSame(ProjectStorageStatus::WaitingForAccess, $storage->status);

        $this->assertSame(implode(' ', [
            'give',
            $storage->id,
            self::FOLDER,
        ])."\n", file_get_contents("{$exports}/asked.list"));
    }

    public function test_a_folder_is_refused_and_nothing_written_where_the_installation_has_no_host_folders(): void
    {
        $this->actor();

        $exports = $this->exportsFolder();
        $project = $this->projectIn('');

        config(['journal.projects.host_folders' => false]);

        $data = RequestFolderAccessData::from(['folder' => self::FOLDER]);

        $this->assertThrows(fn () => $this->dispatch(new RequestFolderAccessCommand($project->id, $data)), ProjectRefused::class);
        $this->assertCount(0, $project->allStorages());
        $this->assertFileDoesNotExist("{$exports}/asked.list");
    }

    public function test_a_folder_the_project_has_already_is_refused(): void
    {
        $this->actor();

        $this->exportsFolder();

        $project = $this->projectIn('');
        $data = RequestFolderAccessData::from(['folder' => self::FOLDER]);

        $this->dispatch(new RequestFolderAccessCommand($project->id, $data));

        $this->expectExceptionObject(ProjectRefused::folderConnected());

        $this->dispatch(new RequestFolderAccessCommand($project->id, $data));
    }

    public function test_the_folder_linked_on_the_users_machine_is_refused_as_linked(): void
    {
        [$project, $code] = $this->waitingProject($this->actor(), '');

        $this->sendReport($project, $code, self::FOLDER);

        $this->dispatch($this->linkChoice($project->id, ProjectLinkChoice::Confirm));

        $data = RequestFolderAccessData::from(['folder' => self::FOLDER]);

        $this->expectExceptionObject(ProjectRefused::folderLinked());

        $this->dispatch(new RequestFolderAccessCommand($project->id, $data));
    }

    public function test_a_folder_in_the_shared_projects_folder_is_inspected_without_a_request(): void
    {
        $this->actor();

        config(['journal.projects.host_folder' => '/projects']);

        Bus::fake([InspectFolder::class]);

        $exports = $this->exportsFolder();
        $project = $this->projectIn('');
        $data = RequestFolderAccessData::from(['folder' => '/projects/atlas']);

        $this->dispatch(new RequestFolderAccessCommand($project->id, $data));

        $storage = $project->allStorages()->sole();

        $this->assertSame(ProjectStorageStatus::NotChecked, $storage->status);
        $this->assertFileDoesNotExist("{$exports}/asked.list");
        Bus::assertDispatched(InspectFolder::class, static fn (InspectFolder $job): bool => $job->storageId === $storage->id);
    }
}
