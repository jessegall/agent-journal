<?php

declare(strict_types=1);

namespace Tests\Deprecated\Docker;

use App\Engine\Docker\Dtos\ContainerStart;
use App\Engine\Docker\Dtos\Mount;
use App\Deprecated\Projects\Dtos\FolderOperation;
use App\Deprecated\Projects\Enums\ProjectFolderOperationType;
use App\Deprecated\Projects\Project\ProjectFolderService;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\Deprecated\Support\TimeLimits\TimeLimit;
use Tests\Deprecated\Docker\DockerTestCase;

/**
 * The project manager in the agent daemon prepares an exported folder once, writing its marker without replacing a
 * marker of another folder, echoes the operation and the folder's identity, proves direct reading, and answers the same
 * when the folder is read back after a lost answer.
 */
#[TimeLimit(seconds: 600, reason: 'A first run builds the project manager image; later runs reuse its cache.')]
final class ProjectFolderServiceTest extends DockerTestCase
{
    private string $volume;

    protected function setUp(): void
    {
        parent::setUp();

        $this->volume = 'journal-test-export-'.Str::lower(Str::random(8));
        $this->engine()->post('/volumes/create', ['Name' => $this->volume])->throw();
    }

    protected function tearDown(): void
    {
        $this->engine()->delete("/volumes/{$this->volume}?force=true");

        parent::tearDown();
    }

    #[Test]
    public function a_prepared_folder_is_read_back_with_the_same_receipt(): void
    {
        $folderService = $this->app->make(ProjectFolderService::class);

        $prepared = $folderService->run(
            ProjectFolderOperationType::Prepare,
            $this->volume,
            new FolderOperation('folder-1', 'operation-1', 1),
        );
        $readBack = $folderService->run(
            ProjectFolderOperationType::Inspect,
            $this->volume,
            new FolderOperation('folder-1', 'operation-1', 1),
        );

        $this->assertTrue($prepared->replies('folder-1', 'operation-1', 1));
        $this->assertNull($prepared->diagnostic);
        $this->assertTrue($prepared->capabilities->allowsDirectRead);
        $this->assertTrue($prepared->capabilities->allowsDirectWrite);
        $this->assertNull($prepared->writeDiagnostic);
        $this->assertNotNull($prepared->identity);
        $this->assertSame([$prepared->identity, null], [$readBack->identity, $readBack->diagnostic]);
        $this->assertSame([false, 'not_a_plain_git_checkout'], [
            $prepared->capabilities->allowsLinkedRead,
            $prepared->worktreeDiagnostic,
        ]);
    }

    #[Test]
    public function a_git_checkout_with_a_commit_is_offered_worktrees(): void
    {
        $this->inExport('git init -q -b main /export && cd /export && echo hello > readme.txt && git add readme.txt'
            .' && git -c user.email=owner@example.com -c user.name=Owner commit -q -m first');

        $prepared = $this->app->make(ProjectFolderService::class)
            ->run(
                ProjectFolderOperationType::Prepare,
                $this->volume,
                new FolderOperation('folder-1', 'operation-1', 1),
            );

        $this->assertSame([true, null], [$prepared->capabilities->allowsLinkedRead, $prepared->worktreeDiagnostic]);
    }

    /**
     * Runs a shell line as the agents' user in the manager image, with the export volume at /export.
     */
    private function inExport(string $line): void
    {
        $this->app->make(ProjectFolderService::class)
            ->run(
                ProjectFolderOperationType::Inspect,
                $this->volume,
                new FolderOperation('folder-0', 'operation-0', 1),
            );
        $container = $this->docker()->startContainer(new ContainerStart(
            ProjectFolderService::PROJECT_IMAGE,
            'journal-docker-test-'.Str::lower(Str::random(8)),
            ['-r', 'passthru('.var_export("HOME=/tmp {$line} 2>&1", true).');'],
            mounts: [new Mount($this->volume, '/export', false)],
        ));
        $this->started($container);
        $this->exitCodeOf($container);
    }

    #[Test]
    public function a_probe_file_another_run_of_the_operation_left_does_not_read_as_unwritable(): void
    {
        $folderService = $this->app->make(ProjectFolderService::class);
        $folderService->run(
            ProjectFolderOperationType::Prepare,
            $this->volume,
            new FolderOperation('folder-1', 'operation-1', 1),
        );
        $this->inExport('touch /export/.journal-write-probe-operation-1');

        $again = $folderService->run(
            ProjectFolderOperationType::Inspect,
            $this->volume,
            new FolderOperation('folder-1', 'operation-1', 1),
        );

        $this->assertSame([true, null], [$again->capabilities->allowsDirectWrite, $again->writeDiagnostic]);
    }

    #[Test]
    public function a_folder_marked_for_another_folder_is_refused(): void
    {
        $folderService = $this->app->make(ProjectFolderService::class);
        $folderService->run(
            ProjectFolderOperationType::Prepare,
            $this->volume,
            new FolderOperation('folder-1', 'operation-1', 1),
        );

        $other = $folderService->run(
            ProjectFolderOperationType::Prepare,
            $this->volume,
            new FolderOperation('folder-2', 'operation-2', 1),
        );

        $this->assertSame('marker_of_another_folder', $other->diagnostic);
    }

    #[Test]
    public function a_folder_never_prepared_reads_back_as_unmarked(): void
    {
        $readBack = $this->app->make(ProjectFolderService::class)
            ->run(
                ProjectFolderOperationType::Inspect,
                $this->volume,
                new FolderOperation('folder-1', 'operation-1', 1),
            );

        $this->assertSame('marker_missing', $readBack->diagnostic);
    }
}
