<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Commands\UnlinkProjectStorage\UnlinkProjectStorageCommand;
use Domain\Projects\Commands\UpdateProjectLink\UpdateProjectLinkCommand;
use Domain\Projects\Data\UpdateProjectLinkData;
use Domain\Projects\Enums\ProjectLinkChoice;
use Domain\Projects\Enums\ProjectLinkStatus;
use Domain\Projects\Enums\ProjectStorageStatus;
use Domain\Projects\Jobs\UnlinkProjectFolder;
use Domain\Projects\Tests\Support\SeedsLinks;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Support\Facades\Bus;

#[Tests(UnlinkProjectStorageCommand::class)]
final class UnlinkProjectStorageTest extends EngineTestCase
{
    use SeedsLinks;
    use SeedsStorage;

    public function test_the_folder_is_unlinking_and_its_work_is_queued_once(): void
    {
        Bus::fake([UnlinkProjectFolder::class]);

        $this->actor();

        $project = $this->projectIn('/srv/work/atlas');
        $storage = $project->getFolderStorage();

        $this->dispatch(new UnlinkProjectStorageCommand($project->id, $storage->id));
        $this->dispatch(new UnlinkProjectStorageCommand($project->id, $storage->id));

        $this->assertSame(ProjectStorageStatus::Unlinking, $storage->fresh()->status);
        $this->assertCount(1, $project->allOperations());
        Bus::assertDispatchedTimes(UnlinkProjectFolder::class, 2);
    }

    public function test_the_folder_of_a_link_ends_its_key(): void
    {
        Bus::fake([UnlinkProjectFolder::class]);

        [$project, $code] = $this->waitingProject($this->actor(), '');

        $this->sendReport($project, $code, '/Users/someone/site');

        $this->dispatch(new UpdateProjectLinkCommand($project->id, UpdateProjectLinkData::from(['choice' => ProjectLinkChoice::Confirm])));

        $storage = $project->fresh()->getFolderStorage();

        $this->dispatch(new UnlinkProjectStorageCommand($project->id, $storage->id));

        $link = $this->linkOf($project);

        $this->assertSame(ProjectLinkStatus::Waiting, $link->status);
        $this->assertTrue($link->key()->isEmpty());
    }
}
