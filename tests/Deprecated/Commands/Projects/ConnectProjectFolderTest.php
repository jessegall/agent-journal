<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Projects;

use App\Deprecated\Projects\Commands\ConnectProjectFolder\ConnectProjectFolderCommand;
use App\Deprecated\Projects\Enums\ProjectFolderStatus;
use App\Deprecated\Projects\Exceptions\ProjectFolderRefused;
use App\Deprecated\Projects\Jobs\PrepareProjectFolder;
use App\Deprecated\Projects\Models\Project;
use App\Deprecated\Projects\Models\ProjectFolder;
use Illuminate\Support\Facades\Queue;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * The owner connects an exported folder: it becomes a project with its default environment and a folder being
 * prepared, queued once the change commits; connecting it again retries a failed one without a second project, and a
 * folder the installation does not export is refused.
 */
#[TestsCommand(ConnectProjectFolderCommand::class)]
final class ConnectProjectFolderTest extends TestCase
{
    use RefreshHookDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        $this->journal->owner()->exportFolders(['orchard' => '/srv/orchard']);
    }

    public function test_an_exported_folder_becomes_a_project_being_prepared(): void
    {
        $this->journal->asOwner(new ConnectProjectFolderCommand('orchard', 'Orchard'));

        $folder = ProjectFolder::query()->ofExport('orchard')->first();
        $project = Project::query()->whereKey($folder?->project_id)->sole();
        $this->assertSame(['Orchard', ProjectFolderStatus::Preparing], [$project->label, $folder?->status]);
        Queue::assertPushed(PrepareProjectFolder::class, fn (PrepareProjectFolder $job) => $job->folderId === $folder?->id);
    }

    public function test_connecting_again_retries_a_failed_folder_without_a_second_project(): void
    {
        $this->journal->asOwner(new ConnectProjectFolderCommand('orchard', 'Orchard'));
        $folder = ProjectFolder::query()->ofExport('orchard')->first();
        $folder?->fail((string) $folder?->operation_id, 1, 'export_missing');

        $this->journal->asOwner(new ConnectProjectFolderCommand('orchard', 'Orchard again'));

        $retried = ProjectFolder::query()->ofExport('orchard')->first();
        $this->assertSame([ProjectFolderStatus::Preparing, 2], [$retried?->status, $retried?->generation]);
        $this->assertSame(1, ProjectFolder::query()->count());
    }

    public function test_a_folder_the_installation_does_not_export_is_refused(): void
    {
        $this->expectException(ProjectFolderRefused::class);

        $this->journal->asOwner(new ConnectProjectFolderCommand('elsewhere', 'Elsewhere'));
    }

    public function test_connecting_a_ready_folder_again_validations_it_again(): void
    {
        $this->journal->asOwner(new ConnectProjectFolderCommand('orchard', 'Orchard'));
        $folder = ProjectFolder::query()->ofExport('orchard')->first();
        $folder?->verify((string) $folder?->operation_id, 1, 'device:inode', 'export_not_writable', null);

        $this->journal->asOwner(new ConnectProjectFolderCommand('orchard', 'Orchard'));

        $checked = ProjectFolder::query()->ofExport('orchard')->first();
        $this->assertSame([ProjectFolderStatus::Preparing, 2], [$checked?->status, $checked?->generation]);
    }
}
