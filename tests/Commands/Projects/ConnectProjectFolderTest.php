<?php

declare(strict_types=1);

namespace Tests\Commands\Projects;

use App\Projects\Commands\ConnectProjectFolder\ConnectProjectFolderCommand;
use App\Projects\Enums\ProjectFolderStatus;
use App\Projects\Exceptions\ProjectFolderRefused;
use App\Projects\Jobs\PrepareProjectFolder;
use App\Projects\Models\Project;
use App\Projects\Models\ProjectFolder;
use App\Resolvers\Projects\ProjectFolderResolver;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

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

        $folder = ProjectFolderResolver::forExport('orchard')->optional()->resolve()->getOrElse(null);
        $project = Project::query()->whereKey($folder?->project_id)->sole();
        $this->assertSame(['Orchard', ProjectFolderStatus::Preparing], [$project->label, $folder?->status]);
        Queue::assertPushed(PrepareProjectFolder::class, fn (PrepareProjectFolder $job) => $job->folderId === $folder?->id);
    }

    public function test_connecting_again_retries_a_failed_folder_without_a_second_project(): void
    {
        $this->journal->asOwner(new ConnectProjectFolderCommand('orchard', 'Orchard'));
        $folder = ProjectFolderResolver::forExport('orchard')->optional()->resolve()->getOrElse(null);
        $folder?->fail((string) $folder?->operation_id, 1, 'export_missing');

        $this->journal->asOwner(new ConnectProjectFolderCommand('orchard', 'Orchard again'));

        $retried = ProjectFolderResolver::forExport('orchard')->optional()->resolve()->getOrElse(null);
        $this->assertSame([ProjectFolderStatus::Preparing, 2], [$retried?->status, $retried?->generation]);
        $this->assertSame(1, ProjectFolder::query()->count());
    }

    public function test_a_folder_the_installation_does_not_export_is_refused(): void
    {
        $this->expectException(ProjectFolderRefused::class);

        $this->journal->asOwner(new ConnectProjectFolderCommand('elsewhere', 'Elsewhere'));
    }

    public function test_connecting_a_ready_folder_again_checks_it_again(): void
    {
        $this->journal->asOwner(new ConnectProjectFolderCommand('orchard', 'Orchard'));
        $folder = ProjectFolderResolver::forExport('orchard')->optional()->resolve()->getOrElse(null);
        $folder?->verify((string) $folder?->operation_id, 1, 'device:inode', 'export_not_writable', null);

        $this->journal->asOwner(new ConnectProjectFolderCommand('orchard', 'Orchard'));

        $checked = ProjectFolderResolver::forExport('orchard')->optional()->resolve()->getOrElse(null);
        $this->assertSame([ProjectFolderStatus::Preparing, 2], [$checked?->status, $checked?->generation]);
    }
}
