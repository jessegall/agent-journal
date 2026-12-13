<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Jobs;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Commands\RequestFolderAccess\RequestFolderAccessCommand;
use Domain\Projects\Data\RequestFolderAccessData;
use Domain\Projects\Enums\ProjectStorageStatus;
use Domain\Projects\Jobs\InspectFolder;
use Domain\Projects\Jobs\ReadFolderAccess;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectStorage;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Support\Facades\Bus;

#[Tests(ReadFolderAccess::class)]
final class ReadFolderAccessTest extends EngineTestCase
{
    private const string REFUSAL = 'it is a link to another place';

    use SeedsStorage;

    public function test_a_given_folder_is_ready_and_a_refused_one_says_why(): void
    {
        $this->actor();

        $exports = $this->exportsFolder();
        $given = $this->waitingFolder($this->projectIn(''), '/srv/work/atlas');
        $refused = $this->waitingFolder($this->projectIn(''), '/srv/work/zeus');

        file_put_contents("{$exports}/bound.list", "{$given->id} 16777220:1234 /srv/work/atlas\n");
        file_put_contents("{$exports}/refusal.txt", "{$refused->id} ".self::REFUSAL."\n");

        Bus::fake([InspectFolder::class]);

        $this->read();

        $this->assertSame(ProjectStorageStatus::NotChecked, $given->fresh()->status);
        Bus::assertDispatched(InspectFolder::class, static fn (InspectFolder $job): bool => $job->storageId === $given->id);
        $this->assertSame(ProjectStorageStatus::Refused, $refused->fresh()->status);
        $this->assertSame(self::REFUSAL, $refused->fresh()->note);
    }

    public function test_a_folder_the_server_waits_with_says_so_and_keeps_waiting(): void
    {
        $this->actor();

        $exports = $this->exportsFolder();
        $storage = $this->waitingFolder($this->projectIn(''), '/srv/work/atlas');

        file_put_contents("{$exports}/status", "waiting\n");

        $this->read();

        $this->assertSame(ProjectStorageStatus::WaitingForAccess, $storage->fresh()->status);
        $this->assertSame(__('projects.access.waiting_for_agents'), $storage->fresh()->note);
    }

    /**
     * A folder of the project that waits for access.
     */
    private function waitingFolder(Project $project, string $folder): ProjectStorage
    {
        $this->dispatch(new RequestFolderAccessCommand($project->id, RequestFolderAccessData::from(['folder' => $folder])));

        return $project->allStorages()->sole();
    }

    /**
     * @return void
     */
    private function read(): void
    {
        $this->app->make(Dispatcher::class)->dispatchSync(new ReadFolderAccess());
    }
}
