<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Projects;

use App\Deprecated\Projects\Enums\ProjectFolderStatus;
use App\Deprecated\Projects\Models\ProjectFolder;
use Illuminate\Database\UniqueConstraintViolationException;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * A project's folder is reserved once per export, becomes ready when its current preparation verifies
 * it, and ignores a callback of another operation or one that comes after it settled.
 */
#[TestsMachinery(ProjectFolder::class)]
final class ProjectFolderTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_an_export_taken_by_another_project_is_refused_by_its_key(): void
    {
        $orchard = $this->journal->owner()->createProject('Orchard');
        $books = $this->journal->createProject('Books');
        $orchard->createProjectFolder('orchard');

        $this->expectException(UniqueConstraintViolationException::class);

        $books->createProjectFolder('orchard');
    }

    public function test_only_the_current_preparation_makes_it_ready(): void
    {
        $folder = $this->journal->owner()->createProject('Orchard')->createProjectFolder('orchard');

        $folder->verify('01m8stale00000000000000000', 1, 'device:inode', null, null);
        $this->assertSame(ProjectFolderStatus::Preparing, $folder->status);

        $folder->verify($folder->operation_id, 1, 'device:inode', null, null);
        $folder->fail($folder->operation_id, 1, 'late');

        $this->assertSame([ProjectFolderStatus::Ready, null], [$folder->refresh()->status, $folder->diagnostic]);
    }

    public function test_a_failed_preparation_keeps_its_diagnostic(): void
    {
        $folder = $this->journal->owner()->createProject('Orchard')->createProjectFolder('orchard');

        $folder->fail($folder->operation_id, 1, 'missing');

        $this->assertSame([ProjectFolderStatus::Failed, 'missing'], [$folder->status, $folder->diagnostic]);
    }
}
