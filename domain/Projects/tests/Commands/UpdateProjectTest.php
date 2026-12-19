<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use App\Engine\Options\Some;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Commands\RecordStorageInspection\RecordStorageInspectionCommand;
use Domain\Projects\Commands\UpdateProject\UpdateProjectCommand;
use Domain\Projects\Data\RecordStorageInspectionData;
use Domain\Projects\Data\StorageInspectionData;
use Domain\Projects\Data\UpdateProjectData;
use Domain\Projects\Enums\ProjectStorageStatus;
use Domain\Projects\Events\ProjectUpdated;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Models\Project;
use Domain\Projects\ProjectsApi;
use Domain\Projects\Resources\ProjectResource;
use Domain\Projects\Tests\Support\SeedsStorage;

#[CommandTest(UpdateProjectCommand::class)]
final class UpdateProjectTest extends EngineTestCase
{
    use SeedsStorage;

    private const string SAMPLE_AGENT_JOURNAL_6 = 'Agent journal 6';

    private const string NEW_FOLDER = '/Users/someone/projects/agent-journal-new';

    public function test_the_segments_given_change(): void
    {
        $project = $this->project();

        $this->recordEvents();

        $updated = $this->dispatch(
            new UpdateProjectCommand($project->id, UpdateProjectData::from(['name' => self::SAMPLE_AGENT_JOURNAL_6])),
        );

        $this->assertSame(self::SAMPLE_AGENT_JOURNAL_6, $updated->name);
        $this->assertRaised(ProjectUpdated::class);
    }

    public function test_a_folder_changed_through_the_update_is_requested_and_checked_anew(): void
    {
        $project = $this->project();
        $exports = $this->exportsFolder();
        $data = UpdateProjectData::from(['folder' => self::NEW_FOLDER]);

        $this->dispatch(new UpdateProjectCommand($project->id, $data));

        $storage = Project::query()->findOrFail($project->id)->getFolderStorage();

        $this->assertSame(self::NEW_FOLDER, $storage->location);
        $this->assertSame(ProjectStorageStatus::WaitingForAccess, $storage->status);

        $request = implode(' ', ['give', $storage->id, self::NEW_FOLDER]);

        $this->assertStringContainsString($request, file_get_contents("{$exports}/asked.list"));
    }

    public function test_a_folder_is_refused_and_nothing_written_where_the_installation_has_no_host_folders(): void
    {
        $project = $this->project();
        $before = Project::query()->findOrFail($project->id)->getFolderStorage();

        $data = UpdateProjectData::from([
            'name' => self::SAMPLE_AGENT_JOURNAL_6,
            'folder' => self::NEW_FOLDER,
        ]);

        config(['journal.projects.host_folders' => false]);

        $this->assertThrows(
            fn () => $this->dispatch(new UpdateProjectCommand($project->id, $data)),
            ProjectRefused::class,
        );

        $kept = Project::query()->findOrFail($project->id);

        $this->assertSame($project->name, $kept->name);
        $this->assertSame($before->location, $kept->getFolderStorage()->location);
    }

    public function test_a_change_without_a_folder_passes_where_the_installation_has_no_host_folders(): void
    {
        $project = $this->project();

        config(['journal.projects.host_folders' => false]);

        $updated = $this->dispatch(
            new UpdateProjectCommand($project->id, UpdateProjectData::from(['name' => self::SAMPLE_AGENT_JOURNAL_6])),
        );

        $this->assertSame(self::SAMPLE_AGENT_JOURNAL_6, $updated->name);
    }

    public function test_an_inspection_of_the_folder_before_it_moved_counts_for_nothing(): void
    {
        $project = $this->project();
        $before = Project::query()->findOrFail($project->id)->getFolderStorage();

        $inspection = StorageInspectionData::from([
            'storageId' => $before->id,
            'generation' => $before->generation,
            'status' => ProjectStorageStatus::Ready,
            'freeBytes' => null,
            'totalBytes' => null,
        ]);

        $this->exportsFolder();

        $this->dispatch(
            new UpdateProjectCommand($project->id, UpdateProjectData::from(['folder' => self::NEW_FOLDER])),
        );

        $data = RecordStorageInspectionData::from(['inspections' => [$inspection]]);

        $this->dispatch(new RecordStorageInspectionCommand($project->id, $data));

        $after = Project::query()->findOrFail($project->id)->getFolderStorage();

        $this->assertSame(ProjectStorageStatus::WaitingForAccess, $after->status);
    }

    private function project(): ProjectResource
    {
        $this->actor();

        return $this->domain(ProjectsApi::class)->create(
            name: 'Agent journal',
            folder: new Some('/Users/someone/projects/agent-journal'),
        );
    }
}
