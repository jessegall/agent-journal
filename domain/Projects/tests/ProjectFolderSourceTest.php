<?php

declare(strict_types=1);

namespace Domain\Projects\Tests;

use App\Engine\Docker\Dto\Mount;
use App\Engine\Projects\Enums\FolderMode;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Actors\ActorsApi;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Projects\Commands\UpdateProject\UpdateProjectCommand;
use Domain\Projects\Data\UpdateProjectData;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Support\ProjectFolderSource;
use Domain\Projects\Tests\Support\SeedsNativeHosts;
use Illuminate\Support\Facades\Queue;

#[Tests(ProjectFolderSource::class)]
final class ProjectFolderSourceTest extends EngineTestCase
{
    use SeedsNativeHosts;

    public function test_a_reading_subagent_mounts_the_folder_its_parent_writes_in_read_only_and_takes_no_lock(): void
    {
        Queue::fake([ReplyToMessage::class]);

        [$host] = $this->hostWithCheckout();
        $reader = $this->readerOf($host, $this->mountedRunOf($host, 'claude'));
        $hostActor = $this->domain(ActorsApi::class)->findOrFail($host->actorId);
        $folders = $this->app->make(ProjectFolderSource::class);

        $folders->folderFor($hostActor)->get();

        $locks = $this->countOfLocks();
        $folder = $folders->folderFor($reader)->get();
        $projectMount = collect($folder->mounts)->first(static fn (Mount $mount): bool => $mount->target === ProjectFolderSource::FOLDER);

        $this->assertTrue($projectMount->isReadOnly);
        $this->assertSame($locks, $this->countOfLocks());
    }

    public function test_a_worktree_whose_repository_was_replaced_is_not_mounted(): void
    {
        $this->actor();

        $project = $this->readyProject();
        [$host, $checkout] = $this->hostWithCopy($project, $this->agentsDocker(), FolderMode::Worktree);
        $hostActor = $this->domain(ActorsApi::class)->findOrFail($host->actorId);
        $folders = $this->app->make(ProjectFolderSource::class);

        $this->assertSame($checkout->mountKey(), $folders->folderFor($hostActor)->get()->key->get());

        $this->dispatch(new UpdateProjectCommand($project->id, UpdateProjectData::from([
            'folder' => '/projects/moved',
        ])));

        $this->recordReady($checkout->source()->firstOrFail());

        $this->expectExceptionObject(ProjectRefused::folderChanged());

        $folders->folderFor($hostActor);
    }

    /**
     * How many folder locks are held.
     */
    private function countOfLocks(): int
    {
        return $this->getConnection()->table('storage_locks')->count();
    }
}
