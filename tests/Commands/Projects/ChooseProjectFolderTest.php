<?php

declare(strict_types=1);

namespace Tests\Commands\Projects;

use App\Projects\Commands\ChooseProjectFolder\ChooseProjectFolderCommand;
use App\Projects\Dtos\ProjectExport;
use App\Projects\Project\ConnectFoundFolder;
use App\Projects\Project\ProjectExportCatalogue;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * A folder of the journal's machine the owner chose is asked for under a free id its name gives, and its connection
 * is queued for when the updater has shared it.
 */
#[TestsCommand(ChooseProjectFolderCommand::class)]
final class ChooseProjectFolderTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_folder_is_requested_and_its_connection_queued(): void
    {
        Queue::fake();
        $this->journal->owner()->requestFolders(['shop' => '/srv/old/shop']);

        $exportId = $this->journal->asOwner(new ChooseProjectFolderCommand('/home/lee/shop'));

        $waiting = array_map(
            fn (ProjectExport $export) => [$export->id, $export->hostPath],
            $this->app->make(ProjectExportCatalogue::class)->waiting(),
        );
        $this->assertSame('shop-2', $exportId);
        $this->assertContains(['shop-2', '/home/lee/shop'], $waiting);
        Queue::assertPushed(ConnectFoundFolder::class, fn (ConnectFoundFolder $job) => $job->exportId === 'shop-2');
    }
}
