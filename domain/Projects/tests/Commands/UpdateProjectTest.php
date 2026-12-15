<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Commands\RecordStorageInspection\RecordStorageInspectionCommand;
use Domain\Projects\Commands\UpdateProject\UpdateProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Data\RecordStorageInspectionData;
use Domain\Projects\Data\StorageInspectionData;
use Domain\Projects\Data\UpdateProjectData;
use Domain\Projects\Enums\ProjectStorageStatus;
use Domain\Projects\Events\ProjectUpdated;
use Domain\Projects\ProjectsApi;
use Domain\Projects\Resources\ProjectResource;
use Domain\Projects\Tests\Support\SeedsStorage;
use PhpOption\None;

#[Tests(UpdateProjectCommand::class)]
final class UpdateProjectTest extends EngineTestCase
{
    use SeedsStorage;

    private const string SAMPLE_AGENT_JOURNAL_6 = 'Agent journal 6';

    private const string NEW_FOLDER = '/Users/someone/projects/agent-journal-new';

    public function test_the_segments_given_change(): void
    {
        $project = $this->project();

        $this->recordEvents();

        $updated = $this->dispatch(new UpdateProjectCommand($project->id, UpdateProjectData::from(['name' => self::SAMPLE_AGENT_JOURNAL_6])));

        $this->assertSame(self::SAMPLE_AGENT_JOURNAL_6, $updated->name);
        $this->assertRaised(ProjectUpdated::class);
    }

    public function test_a_folder_changed_through_the_update_is_requested_and_checked_anew(): void
    {
        $project = $this->project();
        $exports = $this->exportsFolder();
        $data = UpdateProjectData::from(['folder' => self::NEW_FOLDER]);

        $this->dispatch(new UpdateProjectCommand($project->id, $data));

        $storage = $this->domain(ProjectsApi::class)->findOrFail($project->id)->getFolderStorage();

        $this->assertSame(self::NEW_FOLDER, $storage->location);
        $this->assertSame(ProjectStorageStatus::WaitingForAccess, $storage->status);
        $request = implode(' ', [
            'give',
            $storage->id,
            self::NEW_FOLDER,
        ]);

        $this->assertStringContainsString($request, file_get_contents("{$exports}/asked.list"));
    }

    public function test_an_inspection_of_the_folder_before_it_moved_counts_for_nothing(): void
    {
        $project = $this->project();
        $before = $this->domain(ProjectsApi::class)->findOrFail($project->id)->getFolderStorage();
        $inspection = StorageInspectionData::from([
            'storageId' => $before->id,
            'generation' => $before->generation,
            'status' => ProjectStorageStatus::Ready,
            'freeBytes' => None::create(),
            'totalBytes' => None::create(),
        ]);

        $this->exportsFolder();
        $this->dispatch(new UpdateProjectCommand($project->id, UpdateProjectData::from(['folder' => self::NEW_FOLDER])));

        $data = RecordStorageInspectionData::from(['inspections' => [$inspection]]);

        $this->dispatch(new RecordStorageInspectionCommand($project->id, $data));

        $after = $this->domain(ProjectsApi::class)->findOrFail($project->id)->getFolderStorage();

        $this->assertSame(ProjectStorageStatus::WaitingForAccess, $after->status);
    }

    private function project(): ProjectResource
    {
        $this->actor();

        return $this->domain(ProjectsApi::class)->create(CreateProjectData::from([
            'name' => 'Agent journal',
            'folder' => '/Users/someone/projects/agent-journal',
        ]));
    }
}
