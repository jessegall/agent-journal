<?php

declare(strict_types=1);

namespace Tests\Machinery\Projects;

use App\Projects\Enums\ProjectFolderStatus;
use App\Projects\Models\ProjectFolder;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * A project's folder is reserved once per project and export, becomes ready when its current preparation verifies
 * it, and ignores a callback of another operation or one that comes after it settled.
 */
#[TestsMachinery(ProjectFolder::class)]
final class ProjectFolderTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_reserving_the_same_pair_again_replies_the_one_record(): void
    {
        $project = $this->journal->owner()->createProject('Orchard');

        $first = ProjectFolder::create($project, 'orchard');
        $again = ProjectFolder::create($project, 'orchard');

        $this->assertSame($first?->id, $again?->id);
        $this->assertSame(1, ProjectFolder::query()->count());
    }

    public function test_an_export_taken_by_another_project_is_not_reserved(): void
    {
        $orchard = $this->journal->owner()->createProject('Orchard');
        $books = $this->journal->createProject('Books');
        ProjectFolder::create($orchard, 'orchard');

        $this->assertNull(ProjectFolder::create($books, 'orchard'));
    }

    public function test_only_the_current_preparation_makes_it_ready(): void
    {
        $folder = ProjectFolder::create($this->journal->owner()->createProject('Orchard'), 'orchard');

        $folder?->verify('01m8stale00000000000000000', 1, 'device:inode', null, null);
        $this->assertSame(ProjectFolderStatus::Preparing, $folder?->status);

        $folder?->verify((string) $folder?->operation_id, 1, 'device:inode', null, null);
        $folder?->fail((string) $folder?->operation_id, 1, 'late');

        $this->assertSame([ProjectFolderStatus::Ready, null], [$folder?->refresh()->status, $folder?->diagnostic]);
    }

    public function test_a_failed_preparation_keeps_its_diagnostic(): void
    {
        $folder = ProjectFolder::create($this->journal->owner()->createProject('Orchard'), 'orchard');

        $folder?->fail((string) $folder?->operation_id, 1, 'missing');

        $this->assertSame([ProjectFolderStatus::Failed, 'missing'], [$folder?->status, $folder?->diagnostic]);
    }
}
