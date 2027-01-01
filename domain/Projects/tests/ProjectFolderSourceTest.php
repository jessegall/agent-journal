<?php

declare(strict_types=1);

namespace Domain\Projects\Tests;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\Mount;
use App\Engine\Drivers\Enums\StartStep;
use App\Engine\Options\None;
use App\Engine\Projects\Dto\WorkingFolder;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Contracts\SessionRunner;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Enums\ProcessType;
use App\Engine\Shell\Models\Process;
use Domain\Core\Agents\Commands\ResumeTurnDelivery\ResumeTurnDeliveryCommand;
use Domain\Core\Agents\Data\DeliveryVersionData;
use Domain\Core\Agents\Enums\AgentStartStatus;
use Domain\Core\Agents\Enums\StartStepStatus;
use Domain\Core\Agents\Jobs\DeliverMessage;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Jobs\ReplyToNotice;
use Domain\Core\Agents\Models\AgentStart;
use Domain\Core\Agents\Models\TurnDelivery;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Projects\Commands\CreateProjectCheckout\CreateProjectCheckoutCommand;
use Domain\Projects\Commands\CreateStorageLock\CreateStorageLockCommand;
use Domain\Projects\Commands\DeleteStorageLocks\DeleteStorageLocksCommand;
use Domain\Projects\Commands\UpdateProject\UpdateProjectCommand;
use Domain\Projects\Data\CreateProjectCheckoutData;
use Domain\Projects\Data\CreateStorageLockData;
use Domain\Projects\Data\UpdateProjectData;
use Domain\Projects\Enums\CheckoutRole;
use Domain\Projects\Enums\FolderMode;
use Domain\Projects\Enums\ProjectCheckoutStatus;
use Domain\Projects\Exceptions\FolderPreparing;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Jobs\PrepareProjectCheckout;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectCheckout;
use Domain\Projects\Support\ProjectFolderSource;
use Domain\Projects\Tests\Support\SeedsAgentProjects;
use Domain\Projects\Tests\Support\SeedsNativeHosts;
use Domain\Projects\Tests\Support\StartsProcesses;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(ProjectFolderSource::class)]
final class ProjectFolderSourceTest extends EngineTestCase
{
    use SeedsAgentProjects;
    use SeedsInbox;
    use SeedsNativeHosts;
    use StartsProcesses;

    #[WritesRecords('a checkout a reading child holds, which only a start makes')]
    public function test_only_an_agent_with_a_checkout_it_may_write_mounts_a_writable_folder(): void
    {
        $this->actor();
        $agent = $this->agentWithProjects($this->readyProject());
        $actor = $this->app->make(ActorResolver::class)->actorOf($agent->actorId);
        $source = $this->app->make(ProjectFolderSource::class);

        $asWriter = $source->mountsWritableFolderFor($actor);

        ProjectCheckout::query()->activeOf($agent->actorId)->update(['role' => CheckoutRole::Reader]);

        $this->assertSame([true, false, false], [
            $asWriter,
            $source->mountsWritableFolderFor($actor),
            $source->mountsWritableFolderFor($this->newActor()),
        ]);
    }

    #[WritesRecords('an address a machine reported for the folder')]
    public function test_an_agent_works_on_the_repository_of_its_project_however_the_address_is_written(): void
    {
        [$host, $checkout] = $this->hostWithCheckout();

        Project::query()->whereKey($checkout->project_id)->update(['remote' => 'git@github.com:acme/shop.git']);
        $this->mountedRunOf($host, 'claude');

        $source = $this->app->make(ProjectFolderSource::class);

        $this->assertTrue($source->worksOnRepository($host, 'https://github.com/acme/shop'));
        $this->assertFalse($source->worksOnRepository($host, 'https://github.com/acme/other'));
        $this->assertFalse($source->worksOnRepository($this->newActor(), 'https://github.com/acme/shop'));
    }

    public function test_a_waiting_message_is_queued_again_when_the_folder_lock_is_released(): void
    {
        Queue::fakeExcept([DeliverMessage::class]);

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

    public function test_news_that_meets_a_taken_folder_keeps_the_message_waiting_until_the_folder_is_free(): void
    {
        Queue::fakeExcept([DeliverMessage::class]);

        $user = $this->actor();
        $project = $this->readyProject();
        $agent = $this->agentWithProjects($project);
        $holder = $this->agentWithProjects($project);
        $holderRun = $this->workInRun($holder, 'x');

        $this->lockFolderFor($holder, $project);

        $inboxId = $this->openInbox('Talk', [$user, $agent])->id;
        $sessions = $this->mock(SessionRunner::class);

        $sessions->shouldReceive('assertImageReady');
        $sessions->shouldReceive('stepsOf')->andReturn([]);
        $sessions->shouldReceive('request')->once()->andReturn(new None());

        $start = static fn (): AgentStart => AgentStart::query()->forActorId($agent->actorId)->sole();
        $news = new ReplyToNotice($agent->actorId, $inboxId, 'Your command ended.');

        $this->journal->dispatched([
            'message' => fn () => $this->domain(InboxesApi::class)->send($inboxId, 'Are you there?'),
            'turn' => fn () => $this->runQueuedReply(),
            'news' => fn () => $this->app->call([$news, 'handle']),
        ], function () use ($start, $inboxId, $holder): void {
            $this->assertCount(1, $this->domain(InboxesApi::class)->findMessages(MessageFilters::inInbox($inboxId)));
            $this->assertSame(AgentStartStatus::Running, $start()->status);
            $this->assertSame([StartStep::WaitForFolder], $start()->stepsThatAre(StartStepStatus::Running));
            $this->assertSame($holder->name(), $start()->steps->items()[0]->holderName->get());
        });

        $this->journal->dispatched([
            new EndDriverRunCommand($holderRun->id),
            'turn' => fn () => $this->runQueuedReply(),
        ], function () use ($start): void {
            $this->assertSame(AgentStartStatus::Finished, $start()->status);
        });
    }

    public function test_a_command_another_agent_left_running_holds_up_no_message(): void
    {
        Queue::fakeExcept([DeliverMessage::class]);

        $user = $this->actor();
        $project = $this->readyProject();
        $agent = $this->agentWithProjects($project);
        $holder = $this->agentWithProjects($project);
        $holderRun = $this->workInRun($holder, 'x');

        $this->lockFolderFor($holder, $project);

        $process = $this->asActor($holder, fn () => $this->startProcess(ProcessType::Command));
        $inboxId = $this->openInbox('Talk', [$user, $agent])->id;
        $sessions = $this->mock(SessionRunner::class);

        $sessions->shouldReceive('assertImageReady');
        $sessions->shouldReceive('stepsOf')->andReturn([]);
        $sessions->shouldReceive('request')->once()->andReturn(new None());

        $start = static fn (): AgentStart => AgentStart::query()->forActorId($agent->actorId)->sole();

        $this->journal->dispatched([
            'message' => fn () => $this->domain(InboxesApi::class)->send($inboxId, 'Are you there?'),
            'turn' => fn () => $this->runQueuedReply(),
        ], function () use ($start): void {
            $this->assertSame([StartStep::WaitForFolder], $start()->stepsThatAre(StartStepStatus::Running));
        });

        $this->journal->dispatched([
            new EndDriverRunCommand($holderRun->id),
            'turn' => fn () => $this->runQueuedReply(),
        ], function () use ($start, $process): void {
            $this->assertSame(ProcessStatus::Running, Process::query()->findOrFail($process->id)->status);
            $this->assertSame(AgentStartStatus::Finished, $start()->status);
        });
    }

    public function test_try_again_after_a_copy_failed_waits_for_the_new_copy_and_starts_the_agent_by_itself(): void
    {
        Queue::fakeExcept([DeliverMessage::class]);

        $user = $this->actor();
        $project = $this->readyProject();
        $agent = $this->agentOn($this->codexAccount('Agent'));
        $data = CreateProjectCheckoutData::fromFolderMode(FolderMode::ProjectFolder);

        $this->asActor($agent, fn () => $this->dispatch(new CreateProjectCheckoutCommand($project->id, $data)));
        $this->runQueuedCopy(exitCode: 4);

        $inboxId = $this->openInbox('Talk', [$user, $agent])->id;
        $sessions = $this->mock(SessionRunner::class);

        $sessions->shouldReceive('assertImageReady');
        $sessions->shouldReceive('stepsOf')->andReturn([]);
        $sessions->shouldReceive('request')->once()->andReturn(new None());

        $start = static fn (): AgentStart => AgentStart::query()->forActorId($agent->actorId)->sole();

        $this->journal->dispatched([
            'message' => fn () => $this->domain(InboxesApi::class)->send($inboxId, 'Are you there?'),
            'turn' => fn () => $this->runQueuedReply(),
        ], function () use ($start): void {
            $this->assertSame(AgentStartStatus::Running, $start()->status);
            $this->assertSame([StartStep::CopyProject], $start()->stepsThatAre(StartStepStatus::Running));
        });

        $this->journal->dispatched([
            'copy fails' => fn () => $this->runQueuedCopy(exitCode: 5),
            'turn' => fn () => $this->runQueuedReply(),
        ], function () use ($start): void {
            $this->assertSame(AgentStartStatus::Failed, $start()->status);
        });

        $delivery = TurnDelivery::query()->forActorId($agent->actorId)->sole();

        $this->journal->dispatched([
            new ResumeTurnDeliveryCommand($delivery->id, DeliveryVersionData::new($delivery->version)),
            'turn' => fn () => $this->runQueuedReply(),
        ], function () use ($start): void {
            $this->assertSame(AgentStartStatus::Running, $start()->status);
            $this->assertSame([StartStep::CopyProject], $start()->stepsThatAre(StartStepStatus::Running));
            $this->assertTrue($start()->failure->isEmpty());
        });

        $this->journal->dispatched([
            'copy is made' => fn () => $this->runQueuedCopy(exitCode: 0),
            'turn' => fn () => $this->runQueuedReply(),
        ], function () use ($start): void {
            $this->assertSame(AgentStartStatus::Finished, $start()->status);
        });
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

    #[TestWith([FolderMode::ProjectFolder, '/projects/current/.git'])]
    #[TestWith([FolderMode::Worktree, '/projects/common/.git'])]
    public function test_an_agent_has_git_settings_of_its_own(FolderMode $mode, string $repository): void
    {
        [$agent, $checkout] = $this->agentWithSettings($mode);

        $folder = $this->app->make(ProjectFolderSource::class)->folderFor($agent)->get();

        $this->assertSame(
            ".git/journal/agents/{$checkout->id}",
            $this->mountAt($folder, "{$repository}/journal")->subpath->get(),
        );

        $this->assertTrue($this->mountAt($folder, "{$repository}/config")->isReadOnly);
    }

    public function test_an_agent_that_only_reads_uses_the_settings_of_the_one_whose_folder_it_shares(): void
    {
        Queue::fake([ReplyToMessage::class]);

        [$agent, $checkout] = $this->agentWithSettings(FolderMode::ProjectFolder);

        $reader = $this->readerOf($agent, $this->mountedRunOf($agent, 'claude'));
        $folder = $this->app->make(ProjectFolderSource::class)->folderFor($reader)->get();
        $settings = $this->mountAt($folder, '/projects/current/.git/journal');

        $this->assertSame(".git/journal/agents/{$checkout->id}", $settings->subpath->get());
        $this->assertTrue($settings->isReadOnly);
    }

    #[WritesRecords('a checkout from before agents had Git settings of their own')]
    public function test_an_older_checkout_gets_its_settings_before_the_next_turn_and_keeps_its_start(): void
    {
        [$agent, $checkout] = $this->agentWithSettings(FolderMode::ProjectFolder);

        $checkout->forceFill([
            'has_git_settings' => false,
            'settings_generation' => null,
        ])->save();

        $folders = $this->app->make(ProjectFolderSource::class);

        $this->assertNotEmpty($folders->readableFolderFor($agent)->get()->mounts);

        try {
            $folders->folderFor($agent);
            $this->fail('The turn started without the settings.');
        } catch (FolderPreparing) {
            $this->assertSame(ProjectCheckoutStatus::Preparing, $checkout->fresh()->status);
        }

        $this->prepare($checkout->fresh(), str_repeat('b', 40));

        $this->assertSame(str_repeat('a', 40), $checkout->fresh()->start_commit->get());
        $this->assertTrue($checkout->fresh()->has_git_settings);
        $this->assertTrue($folders->folderFor($agent)->isDefined());
    }

    #[WritesRecords('files replaced under a checkout happen outside the journal; no command makes that')]
    public function test_the_settings_are_laid_out_again_in_a_folder_that_was_replaced(): void
    {
        [$agent, $checkout] = $this->agentWithSettings(FolderMode::ProjectFolder);

        $checkout->storage->forceFill(['generation' => '01jz0000000000000000000000'])->save();

        $this->expectException(FolderPreparing::class);

        $this->app->make(ProjectFolderSource::class)->folderFor($agent);
    }

    public function test_a_folder_without_a_repository_is_looked_at_again_once_another_agent_finds_one(): void
    {
        [$first, $withoutGit] = $this->agentWithSettings(FolderMode::ProjectFolder, hasGit: false);

        $this->assertFalse($withoutGit->needsGitSettings());
        $this->assertTrue($this->app->make(ProjectFolderSource::class)->folderFor($first)->isDefined());

        $this->dispatch(new DeleteStorageLocksCommand($first->actorId()));

        $this->agentWithSettings(FolderMode::ProjectFolder, $withoutGit->project);

        $this->assertTrue($withoutGit->fresh()->needsGitSettings());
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
     * An agent with a checkout in the mode that was prepared, with Git settings of its own when the folder has Git.
     *
     * @param  FolderMode  $mode
     * @param  Project|null  $project
     * @param  bool  $hasGit
     * @return array{AgentResource, ProjectCheckout}
     */
    private function agentWithSettings(
        FolderMode $mode,
        Project|null $project = null,
        bool $hasGit = true,
    ): array {
        $this->actor();

        $agent = $this->host();
        $project ??= $this->readyProject();

        $this->agentsDocker();

        $command = new CreateProjectCheckoutCommand($project->id, CreateProjectCheckoutData::fromFolderMode($mode));
        $created = $this->asActor($agent, fn () => $this->dispatch($command));
        $checkout = Project::query()->findOrFail($project->id)->getCheckout($created->id);

        $this->prepare($checkout, str_repeat('a', 40), $hasGit);

        return [$agent, $checkout->fresh()];
    }

    /**
     * Prepares the checkout on the agents' Docker, whose Git prints the commit.
     */
    private function prepare(ProjectCheckout $checkout, string $commit, bool $hasGit = true): void
    {
        $settings = $hasGit ? "settings-ready\n" : '';
        $job = new PrepareProjectCheckout($checkout->project_id, $checkout->operation_id);

        $this->app->make(DockerService::class)->output = "commit {$commit}\nbranch main\n{$settings}";

        $this->app->call($job->handle(...));
    }

    /**
     * Runs the turn of the newest reply that is queued.
     */
    private function runQueuedReply(): void
    {
        $reply = Queue::pushed(ReplyToMessage::class)->last();

        $this->app->call($reply->handle(...));
    }

    /**
     * Runs the newest work that makes a copy, with Git ending with the exit code.
     */
    private function runQueuedCopy(int $exitCode): void
    {
        $job = Bus::dispatched(PrepareProjectCheckout::class)->last();
        $docker = $this->app->make(DockerService::class);

        $docker->exitCode = $exitCode;
        $docker->output = "commit 0123456789abcdef0123456789abcdef01234567\nbranch journal/copy\n";

        $this->app->call($job->handle(...));

        $docker->output = '';
    }

    /**
     * The folder's mount that stands at the path.
     */
    private function mountAt(WorkingFolder $folder, string $path): Mount
    {
        return collect($folder->mounts)->sole(static fn (Mount $mount): bool => $mount->target === $path);
    }

    /**
     * Has the actor write in the folder of the project.
     */
    private function lockFolderFor(Actor $actor, Project $project): void
    {
        $data = CreateStorageLockData::new($actor->name());
        $storageId = $project->getFolderStorage()->id;

        $this->dispatch(new CreateStorageLockCommand($project->id, $storageId, $actor->actorId(), $data));
    }

    /**
     * How many folder locks are held.
     */
    private function countOfLocks(): int
    {
        return $this->getConnection()->table('storage_locks')->count();
    }
}
