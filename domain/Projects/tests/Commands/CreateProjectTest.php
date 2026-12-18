<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Enums\ProjectStorageStatus;
use Domain\Projects\Enums\StorageOperationType;
use Domain\Projects\Events\ProjectCreated;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Jobs\PrepareProjectRepository;
use Domain\Projects\Models\Project;
use Domain\Projects\ProjectsApi;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Support\Facades\Queue;
use Illuminate\Validation\ValidationException;

#[CommandTest(CreateProjectCommand::class)]
final class CreateProjectTest extends EngineTestCase
{
    use SeedsStorage;

    private const string SAMPLE_AGENT_JOURNAL = 'Agent journal';

    public function test_a_project_gets_the_sequence_number(): void
    {
        $this->recordEvents();

        $authenticatedActorId = $this->actor()->getKey();

        $first = $this->dispatch(new CreateProjectCommand(CreateProjectData::from([
            'name' => self::SAMPLE_AGENT_JOURNAL,
            'folder' => '/Users/someone/projects/agent-journal',
        ])));

        $second = $this->dispatch(new CreateProjectCommand(CreateProjectData::from([
            'name' => self::SAMPLE_AGENT_JOURNAL,
            'folder' => '/Users/someone/projects/agent-journal',
        ])));

        $this->assertSame(self::SAMPLE_AGENT_JOURNAL, $first->name);
        $this->assertSame($first->number + 1, $second->number);
        $this->assertRaised(ProjectCreated::class, fn (ProjectCreated $event) => $event->number === $second->number);
    }

    public function test_a_folder_of_the_server_waits_for_access_like_a_connected_one(): void
    {
        $this->actor();

        $exports = $this->exportsFolder();

        $created = $this->dispatch(new CreateProjectCommand(CreateProjectData::from([
            'name' => self::SAMPLE_AGENT_JOURNAL,
            'folder' => '/srv/work/atlas',
        ])));

        $storage = $this->domain(ProjectsApi::class)->findOrFail($created->id)->allStorages()->sole();

        $this->assertSame(ProjectStorageStatus::WaitingForAccess, $storage->status);

        $this->assertSame(implode(' ', [
            'give',
            $storage->id,
            '/srv/work/atlas',
        ])."\n", file_get_contents("{$exports}/asked.list"));
    }

    public function test_a_folder_is_refused_and_nothing_written_where_the_installation_has_no_host_folders(): void
    {
        $this->actor();

        config(['journal.projects.host_folders' => false]);

        $command = new CreateProjectCommand(CreateProjectData::from([
            'name' => self::SAMPLE_AGENT_JOURNAL,
            'folder' => '/srv/work/atlas',
        ]));

        $this->assertThrows(fn () => $this->dispatch($command), ProjectRefused::class);
        $this->assertDatabaseCount('projects', 0);
        $this->assertDatabaseCount('project_storage', 0);
    }

    public function test_a_project_without_a_folder_is_made_where_the_installation_has_no_host_folders(): void
    {
        $this->actor();

        config(['journal.projects.host_folders' => false]);

        $created = $this->dispatch(new CreateProjectCommand(CreateProjectData::from([
            'name' => self::SAMPLE_AGENT_JOURNAL,
            'folder' => '',
        ])));

        $this->assertSame(self::SAMPLE_AGENT_JOURNAL, $created->name);
    }

    public function test_a_new_project_gets_a_volume_whose_repository_work_is_queued(): void
    {
        $this->actor();

        $this->agentsDocker();

        Queue::fake([PrepareProjectRepository::class]);

        $created = $this->dispatch(new CreateProjectCommand(CreateProjectData::from([
            'name' => self::SAMPLE_AGENT_JOURNAL,
            'folder' => '',
            'startsRepository' => true,
        ])));

        $project = Project::query()->findOrFail($created->id);

        $operation = $project->allOperations()->sole();

        $this->assertSame(StorageOperationType::PrepareRepository, $operation->type);
        $this->assertSame($operation->storage_id, $project->allVolumeStorages()->sole()->id);
        Queue::assertPushed(PrepareProjectRepository::class, static fn (PrepareProjectRepository $job): bool => $job->operationId === $operation->id);
    }

    public function test_a_blank_name_is_refused(): void
    {
        $this->actor();

        $command = new CreateProjectCommand(CreateProjectData::from([
            'name' => '  ',
            'folder' => '/Users/someone/projects/agent-journal',
        ]));

        $this->assertThrows(fn () => $this->dispatch($command), ValidationException::class);
        $this->assertDatabaseCount('projects', 0);
    }
}
