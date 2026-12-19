<?php

declare(strict_types=1);

namespace Domain\Projects\Tests;

use App\Engine\Docker\Dto\Mount;
use App\Engine\Projects\Dto\WorkingFolder;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Actors\Contracts\ActorsApi;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Projects\Commands\CreateStorageLock\CreateStorageLockCommand;
use Domain\Projects\Commands\DeleteStorageLocks\DeleteStorageLocksCommand;
use Domain\Projects\Commands\UpdateProject\UpdateProjectCommand;
use Domain\Projects\Data\CreateStorageLockData;
use Domain\Projects\Data\UpdateProjectData;
use Domain\Projects\Enums\FolderMode;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Support\ProjectFolderSource;
use Domain\Projects\Tests\Support\SeedsAgentProjects;
use Domain\Projects\Tests\Support\SeedsNativeHosts;
use Illuminate\Support\Facades\Queue;

#[Tests(ProjectFolderSource::class)]
final class ProjectFolderSourceTest extends EngineTestCase
{
    use SeedsAgentProjects;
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

        $projectMount = collect($folder->mounts)->first(
            static fn (Mount $mount): bool => $mount->target === ProjectFolderSource::FOLDER,
        );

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

        $this->dispatch(new UpdateProjectCommand($project->id, UpdateProjectData::new(folder: '/projects/moved')));

        $this->recordReady($checkout->source()->firstOrFail());

        $this->expectExceptionObject(ProjectRefused::folderChanged());

        $folders->folderFor($hostActor);
    }

    public function test_a_second_project_stands_beside_the_one_the_agent_works_in_and_is_only_read_while_another_agent_writes_there(): void
    {
        $this->actor();

        $atlas = $this->readyProject('/projects/atlas');
        $hermes = $this->readyProject('/projects/hermes');
        $agent = $this->agentWithProjects($atlas, $hermes);
        $actor = $this->domain(ActorsApi::class)->findOrFail($agent->actorId);
        $folders = $this->app->make(ProjectFolderSource::class);
        $besidePath = $atlas->folderBeside();

        $folder = $folders->folderFor($actor)->get();

        $this->assertSame(ProjectFolderSource::FOLDER, $folder->path);
        $this->assertFalse($this->mountAt($folder, $besidePath)->isReadOnly);

        $this->dispatch(new DeleteStorageLocksCommand($actor->actorId()));

        $this->dispatch(new CreateStorageLockCommand(
            $atlas->id,
            $atlas->getFolderStorage()->id,
            $this->newActor()->actorId(),
            CreateStorageLockData::new('Ada'),
        ));

        $this->assertTrue($this->mountAt($folders->folderFor($actor)->get(), $besidePath)->isReadOnly);
    }

    /**
     * The folder's mount that stands at the path.
     */
    private function mountAt(WorkingFolder $folder, string $path): Mount
    {
        return collect($folder->mounts)->sole(static fn (Mount $mount): bool => $mount->target === $path);
    }

    /**
     * How many folder locks are held.
     */
    private function countOfLocks(): int
    {
        return $this->getConnection()->table('storage_locks')->count();
    }
}
