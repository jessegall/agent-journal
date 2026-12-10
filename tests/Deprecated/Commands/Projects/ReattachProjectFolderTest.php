<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Projects;

use App\Deprecated\Projects\Commands\ConnectProjectFolder\ConnectProjectFolderCommand;
use App\Deprecated\Projects\Commands\ReattachProjectFolder\ReattachProjectFolderCommand;
use App\Deprecated\Projects\Commands\RemoveProject\RemoveProjectCommand;
use App\Deprecated\Projects\Enums\ProjectFolderStatus;
use App\Deprecated\Projects\Exceptions\ProjectFolderRefused;
use App\Deprecated\Projects\Jobs\PrepareProjectFolder;
use Illuminate\Support\Facades\Queue;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\TestCase;

/**
 * The owner brings a removed project's folder back: it is prepared again under a new operation and generation, while
 * connecting its export again as an ordinary retry is refused.
 */
#[TestsCommand(ReattachProjectFolderCommand::class)]
final class ReattachProjectFolderTest extends TestCase
{
    use CommitsHookRecords;

    /**
     * Facts reach a stack once its change commits, so these tests commit and empty what they wrote.
     */
    private const array TABLES = ['agent_stacks', 'shell_receipts'];

    public function test_a_removed_folder_is_prepared_again_only_when_reattached(): void
    {
        Queue::fake();
        $folder = $this->journal->owner()->exportFolders(['orchard' => '/srv/orchard'])->readyFolder('orchard', 'Orchard');
        $this->journal->asOwner(new RemoveProjectCommand($folder->project_id));
        $operation = $folder->refresh()->operation_id;

        $this->assertThrows(
            fn () => $this->journal->asOwner(new ConnectProjectFolderCommand('orchard', 'Orchard')),
            ProjectFolderRefused::class,
        );

        $this->journal->asOwner(new ReattachProjectFolderCommand($folder->project_id));

        $folder->refresh();
        $this->assertSame([ProjectFolderStatus::Preparing, 3], [$folder->status, $folder->generation]);
        $this->assertNotSame($operation, $folder->operation_id);
        Queue::assertPushed(PrepareProjectFolder::class);
    }
}
