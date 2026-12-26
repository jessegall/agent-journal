<?php

declare(strict_types=1);

namespace Domain\Projects\Tests;

use App\Engine\Docker\Dto\Mount;
use App\Engine\Projects\Dto\WorkingFolder;
use App\Engine\Sessions\Contracts\SessionRunner;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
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
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(ProjectFolderSource::class)]
final class ProjectFolderSourceTest extends EngineTestCase
{
    use SeedsAgentProjects;
    use SeedsInbox;
    use SeedsNativeHosts;

    public function test_a_waiting_message_is_queued_again_when_the_folder_lock_is_released(): void
    {
        Queue::fake();

        $user = $this->actor();
        $project = $this->readyProject();
        $agent = $this->agentWithProjects($project);
        $holder = $this->newActor();
        $holderId = $holder->actorId();
        $storageId = $project->getFolderStorage()->id;
        $data = CreateStorageLockData::new($holder->name());

        $this->dispatch(new CreateStorageLockCommand($project->id, $storageId, $holderId, $data));

        $inboxId = $this->openInbox('Talk', [$user, $agent])->id;

        $this->mock(SessionRunner::class)->shouldReceive('assertImageReady');

        $message = $this->domain(InboxesApi::class)->send($inboxId, 'Are you there?');
        $first = Queue::pushed(ReplyToMessage::class)->sole();

        $this->app->call([$first, 'handle']);
        $this->asActor($holder, fn () => $this->dispatch(new DeleteStorageLocksCommand($holderId)));

        $continued = Queue::pushed(ReplyToMessage::class)
            ->filter(static fn (ReplyToMessage $reply): bool => $reply->isEarly)
            ->sole();

        $this->assertSame($message->id, $continued->messageId);
        $this->assertSame($agent->actorId(), $continued->actorId);
    }

    public function test_a_reader_mounts_its_shared_folder_read_only_and_takes_no_lock(): void
    {
        [$host] = $this->hostWithCheckout();
        $reader = $this->readerOf($host, $this->mountedRunOf($host, 'claude'));
        $folders = $this->app->make(ProjectFolderSource::class);

        $folders->folderFor($host)->get();

        $locks = $this->countOfLocks();
        $folder = $folders->folderFor($reader)->get();

        $projectMount = collect($folder->mounts)->first(
            static fn (Mount $mount): bool => $mount->target === ProjectFolderSource::FOLDER,
        );

        $this->assertTrue($projectMount->isReadOnly);
        $this->assertSame($locks, $this->countOfLocks());
        $this->assertTrue($folders->projectKeyFor($host)->isDefined());
    }

    public function test_a_worktree_whose_repository_was_replaced_is_not_mounted(): void
    {
        $this->actor();

        $project = $this->readyProject();
        [$host, $checkout] = $this->hostWithCopy($project, $this->agentsDocker(), FolderMode::Worktree);
        $folders = $this->app->make(ProjectFolderSource::class);

        $this->assertSame($checkout->mountKey(), $folders->folderFor($host)->get()->key->get());

        $this->dispatch(new UpdateProjectCommand($project->id, UpdateProjectData::new(folder: '/projects/moved')));

        $this->recordReady($checkout->source()->firstOrFail());

        $this->expectExceptionObject(ProjectRefused::folderChanged());

        $folders->folderFor($host);
    }

    public function test_a_second_project_stands_beside_the_one_the_agent_works_in_and_is_only_read_while_another_agent_writes_there(): void
    {
        $this->actor();

        $atlas = $this->readyProject('/projects/atlas');
        $hermes = $this->readyProject('/projects/hermes');
        $agent = $this->agentWithProjects($atlas, $hermes);
        $folders = $this->app->make(ProjectFolderSource::class);
        $besidePath = $atlas->folderBeside();

        $folder = $folders->folderFor($agent)->get();

        $this->assertSame(ProjectFolderSource::FOLDER, $folder->path);
        $this->assertFalse($this->mountAt($folder, $besidePath)->isReadOnly);

        $this->dispatch(new DeleteStorageLocksCommand($agent->actorId()));

        $this->dispatch(new CreateStorageLockCommand(
            $atlas->id,
            $atlas->getFolderStorage()->id,
            $this->newActor()->actorId(),
            CreateStorageLockData::new('Ada'),
        ));

        $this->assertTrue($this->mountAt($folders->folderFor($agent)->get(), $besidePath)->isReadOnly);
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
