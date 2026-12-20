<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Commands\CancelFolderAccess\CancelFolderAccessCommand;
use Domain\Projects\Commands\RequestFolderAccess\RequestFolderAccessCommand;
use Domain\Projects\Data\RequestFolderAccessData;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Jobs\InspectFolder;
use Domain\Projects\Jobs\ReadFolderAccess;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Support\Facades\Bus;

#[CommandTest(CancelFolderAccessCommand::class)]
final class CancelFolderAccessTest extends EngineTestCase
{
    use SeedsStorage;

    public function test_a_waiting_folder_is_forgotten_and_its_request_dropped(): void
    {
        $this->actor();

        $exports = $this->exportsFolder();
        $project = $this->projectIn('');

        $this->dispatch(new RequestFolderAccessCommand($project->id, RequestFolderAccessData::new('/srv/work/atlas')));

        $storage = $project->allStorages()->sole();

        $this->dispatch(new CancelFolderAccessCommand($project->id, $storage->id));

        $this->assertSame(0, $project->countStorages());
        $this->assertFileDoesNotExist("{$exports}/request.{$storage->id}");
    }

    public function test_a_folder_the_server_is_giving_at_that_moment_is_taken_away_again(): void
    {
        $this->actor();

        $exports = $this->exportsFolder();
        $project = $this->projectIn('');

        $this->dispatch(new RequestFolderAccessCommand($project->id, RequestFolderAccessData::new('/srv/work/atlas')));

        $storage = $project->allStorages()->sole();

        rename("{$exports}/request.{$storage->id}", "{$exports}/claimed.{$storage->id}");

        $this->dispatch(new CancelFolderAccessCommand($project->id, $storage->id));

        $actual = file_get_contents("{$exports}/request.{$storage->id}");

        $this->assertSame("take {$storage->id}\n", $actual);
    }

    public function test_a_folder_the_server_gave_already_is_not_forgotten_here(): void
    {
        $this->actor();

        $exports = $this->exportsFolder();
        $project = $this->projectIn('');

        $this->dispatch(new RequestFolderAccessCommand($project->id, RequestFolderAccessData::new('/srv/work/atlas')));

        $storage = $project->allStorages()->sole();

        file_put_contents("{$exports}/bound.list", "{$storage->id} 16777220:1234 /srv/work/atlas\n");

        Bus::fake([InspectFolder::class]);

        $this->app->make(Dispatcher::class)->dispatchSync(new ReadFolderAccess());

        $this->expectExceptionObject(ProjectRefused::accessGiven());

        $this->dispatch(new CancelFolderAccessCommand($project->id, $storage->id));
    }
}
