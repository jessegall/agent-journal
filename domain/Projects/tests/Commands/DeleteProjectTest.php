<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use App\Engine\Docker\Dto\ContainerStart;
use Domain\Projects\Commands\CreateProjectBackup\CreateProjectBackupCommand;
use Domain\Projects\Commands\DeleteProject\DeleteProjectCommand;
use Domain\Projects\Data\DeleteProjectData;
use Domain\Projects\Data\StorageContentsData;
use Domain\Projects\Events\ProjectDeleted;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Jobs\BackUpProjectStorage;
use Domain\Projects\Jobs\RemoveProjectLeftover;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectLeftover;
use Domain\Projects\Tests\Support\SeedsDockerWriters;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DeleteProjectCommand::class)]
final class DeleteProjectTest extends EngineTestCase
{
    use SeedsDockerWriters;

    private const string CONTENTS = "new 12 notes.txt\nfingerprint of-the-notes";

    public function test_the_docker_of_its_folders_stops_and_its_data_goes_with_the_project(): void
    {
        $this->actor();

        $root = storage_path('framework/testing/project-docker');

        config(['projects.docker_root' => $root]);

        $agent = $this->dockerWriter();
        $checkout = $this->checkoutOf($agent);
        $docker = $this->startAgent($agent);
        $folder = "{$root}/{$checkout->storage_id}/{$checkout->generation}";

        $this->useDocker($agent);

        $daemons = array_filter(
            $docker->startedContainers,
            static fn (ContainerStart $start): bool => $start->runsDocker,
        );

        $daemonName = $daemons[array_key_last($daemons)]->name;

        Bus::fake([RemoveProjectLeftover::class]);

        $this->dispatch(new DeleteProjectCommand($checkout->project_id, DeleteProjectData::new()));

        $this->assertTrue($docker->inspectNamed($daemonName)->isEmpty());
        $this->assertDirectoryDoesNotExist($folder);
    }

    #[TestWith(['repository_imports'])]
    #[TestWith(['project_github_accounts'])]
    #[TestWith(['repository_publications'])]
    public function test_what_is_kept_of_a_project_and_github_goes_with_it(string $table): void
    {
        $ofProject = array_find(
            Schema::getForeignKeys($table),
            static fn (array $key): bool => $key['columns'] === ['project_id'] && $key['foreign_table'] === 'projects',
        );

        $this->assertNotNull($ofProject);
        $this->assertSame('cascade', $ofProject['on_delete']);
    }

    public function test_the_project_goes_and_what_is_left_of_it_is_written_down_for_its_cleanup(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $folder = Project::query()->findOrFail($project->id)->getFolderStorage();

        $this->recordEvents();

        Bus::fake([RemoveProjectLeftover::class]);

        $deleted = $this->dispatch(new DeleteProjectCommand($project->id, DeleteProjectData::new()));
        $left = ProjectLeftover::query()->findOrFail($deleted->id);

        $this->assertDatabaseCount('projects', 0);
        $this->assertSame($project->id, $left->project_id);
        $this->assertSame([$folder->id], $left->folder_grants);
        $this->assertRaised(ProjectDeleted::class);

        Bus::assertDispatched(
            RemoveProjectLeftover::class,
            static fn (RemoveProjectLeftover $job): bool => $job->deletedId === $deleted->id,
        );
    }

    public function test_work_only_a_copy_holds_is_lost_only_when_a_user_agreed_to_lose_it(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $docker = $this->agentsDocker();
        $copy = $this->readyCopy($project, $docker);

        $docker->output = self::CONTENTS;

        $this->expectExceptionObject(ProjectRefused::lossNeedsUser());

        $this->inspectFiles($project);

        try {
            $this->dispatch(new DeleteProjectCommand($project->id, DeleteProjectData::new()));
        } finally {
            $this->assertTrue(Project::query()->findOrFail($project->id)->hasStorage($copy->id));
        }
    }

    public function test_a_user_who_saw_what_goes_deletes_the_project_and_its_volumes_and_backups_are_kept_for_cleanup(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $docker = $this->agentsDocker();
        $copy = $this->readyCopy($project, $docker);

        $this->writtenBackup($project, $this->fakeSecrets());

        $docker->output = self::CONTENTS;

        Bus::fake([RemoveProjectLeftover::class]);

        $agreed = StorageContentsData::combined([StorageContentsData::fromPrinted(self::CONTENTS)])->fingerprint;

        $this->inspectFiles($project);

        $deleted = $this->dispatch(new DeleteProjectCommand($project->id, DeleteProjectData::new($agreed)));

        $left = ProjectLeftover::query()->findOrFail($deleted->id);

        $this->assertSame($copy->location, $left->volumes->all()[0]->volume->name);
        $this->assertCount(1, $left->backups);
        $this->assertDatabaseCount('projects', 0);
    }

    public function test_work_that_still_runs_keeps_the_project(): void
    {
        $this->actor();

        $project = $this->readyProject();

        Bus::fake([BackUpProjectStorage::class]);

        $this->dispatch(new CreateProjectBackupCommand($project->id));

        $this->expectExceptionObject(ProjectRefused::folderBusy());

        $this->dispatch(new DeleteProjectCommand($project->id, DeleteProjectData::new()));
    }
}
