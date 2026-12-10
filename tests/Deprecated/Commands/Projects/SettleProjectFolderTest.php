<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Projects;

use App\Deprecated\Projects\Commands\SettleProjectFolder\SettleProjectFolderCommand;
use App\Deprecated\Projects\Data\ProjectFolderReceiptData;
use App\Deprecated\Projects\Enums\ProjectFolderStatus;
use App\Deprecated\Projects\Models\ProjectFolder;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * The queue worker settles a folder with the project manager's receipt: a verified, readable folder is ready, a
 * receipt with a diagnostic fails it with that diagnostic, and a receipt of another operation changes nothing.
 */
#[TestsCommand(SettleProjectFolderCommand::class)]
final class SettleProjectFolderTest extends TestCase
{
    use RefreshHookDatabase;

    private ProjectFolder $folder;

    protected function setUp(): void
    {
        parent::setUp();

        $project = $this->journal->owner()->createProject('Orchard');
        $this->folder = $project->createProjectFolder('orchard');
    }

    public function test_a_verified_readable_folder_is_ready(): void
    {
        $this->settle($this->receipt($this->folder->operation_id, 'device:inode'));

        $this->assertSame(ProjectFolderStatus::Ready, $this->folder->refresh()->status);
    }

    public function test_a_receipt_with_a_diagnostic_fails_the_folder(): void
    {
        $this->settle($this->receipt($this->folder->operation_id, null, 'export_not_writable'));

        $this->folder->refresh();
        $this->assertSame(
            [ProjectFolderStatus::Failed, 'export_not_writable'],
            [$this->folder->status, $this->folder->diagnostic],
        );
    }

    public function test_a_receipt_of_another_operation_changes_nothing(): void
    {
        $this->settle($this->receipt('01m8other0000000000000000a', 'device:inode'));

        $this->assertSame(ProjectFolderStatus::Preparing, $this->folder->refresh()->status);
    }

    private function receipt(
        string $operation,
        string|null $identity = null,
        string|null $diagnostic = null,
    ): ProjectFolderReceiptData {
        return ProjectFolderReceiptData::from([
            'operationId' => $operation,
            'generation' => 1,
            'folderId' => $this->folder->id,
            'identity' => $identity,
            'capabilities' => [
                'allowsDirectRead' => $identity !== null,
                'allowsDirectWrite' => false,
                'allowsLinkedRead' => false,
                'allowsLinkedWrite' => false,
            ],
            'diagnostic' => $diagnostic,
        ]);
    }

    private function settle(ProjectFolderReceiptData $receipt): void
    {
        $this->journal->asSystem(new SettleProjectFolderCommand($receipt),
            'folder preparation',
        );
    }
}
