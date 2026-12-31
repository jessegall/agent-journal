<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Listeners;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Domains\Ids;
use App\Engine\Drivers\Enums\StartStep;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Projects\Contracts\WorkingFolderReader;
use App\Engine\Sessions\Contracts\SessionRunner;
use Domain\Chat\Commands\CreateChat\CreateChatCommand;
use Domain\Chat\Data\CreateChatData;
use Domain\Chat\Events\ChatStartedInProject;
use Domain\Chat\Models\DockItem;
use Domain\Core\Agents\Enums\AgentStartStatus;
use Domain\Core\Agents\Enums\StartStepStatus;
use Domain\Core\Agents\Jobs\DeliverMessage;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Models\AgentStart;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Commands\CreateStorageLock\CreateStorageLockCommand;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Data\CreateStorageLockData;
use Domain\Projects\Enums\FolderMode;
use Domain\Projects\Enums\ProjectCheckoutStatus;
use Domain\Projects\Events\ProjectGivenToChat;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Jobs\PrepareProjectCheckout;
use Domain\Projects\Jobs\PrepareProjectRepository;
use Domain\Projects\Jobs\StorageJob;
use Domain\Projects\Listeners\CreateCheckoutOfNewAgent;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectCheckout;
use Domain\Projects\Support\ProjectFolderSource;
use Domain\Projects\Tests\Support\AllowsFolderAgents;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CreateCheckoutOfNewAgent::class)]
final class CreateCheckoutOfNewAgentTest extends EngineTestCase
{
    use AllowsFolderAgents;
    use SeedsAccounts;
    use SeedsInbox;
    use SeedsStorage;

    public function test_an_agent_given_a_project_gets_the_folder_it_chose_as_itself(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $agent = $this->newActor();
        $agentActorId = $agent->actorId();
        $inboxId = $this->openInbox('Atlas', [$agent])->id;

        $event = new ChatStartedInProject(
            $inboxId,
            $agentActorId,
            $project->id,
            new Some(FolderMode::SeparateCopy->value),
        );

        $this->app->call([$this->app->make(CreateCheckoutOfNewAgent::class), 'handle'], ['event' => $event]);

        $checkout = $project->allCheckouts()->sole();

        $this->assertSame($agentActorId, $checkout->actor_id);
        $this->assertSame(FolderMode::SeparateCopy, $checkout->mode);
        $this->assertSame(ProjectCheckoutStatus::Preparing, $checkout->status);
    }

    public function test_an_agent_works_on_the_user_s_machine_where_agents_may(): void
    {
        $project = $this->projectWithFolderAgents($this->actor());
        $agent = $this->newActor();
        $inboxId = $this->openInbox('Atlas', [$agent])->id;
        $event = new ChatStartedInProject($inboxId, $agent->actorId(), $project->id);

        $this->app->call([$this->app->make(CreateCheckoutOfNewAgent::class), 'handle'], ['event' => $event]);

        $this->assertSame(0, $project->countCheckouts());
        $this->assertSame($agent->actorId(), $project->folderAgents()->sole()->actor_id);
    }

    public function test_the_chat_gets_the_project_unless_its_user_kept_the_repository_closed(): void
    {
        $project = $this->projectWithFolderAgents($this->actor());

        $this->recordEvents();

        $this->startChatIn($project, isRepositoryOpened: false);
        $this->assertNotRaised(ProjectGivenToChat::class);

        $this->startChatIn($project, isRepositoryOpened: true);
        $this->assertRaised(ProjectGivenToChat::class);
    }

    public function test_a_chat_started_with_its_project_waits_for_the_files_and_then_works_in_them(): void
    {
        [$agent, $inboxId] = $this->agentAboutToStart();
        $start = static fn (): AgentStart => AgentStart::query()->forActorId($agent->actorId)->sole();

        $this->journal->dispatched([
            'project' => new CreateProjectCommand(CreateProjectData::newRepository('Bookshop')),
            'chat' => fn (array $given) => event($this->chatStarted($inboxId, $agent, $given['project'])),
            'message' => fn () => $this->domain(InboxesApi::class)->send($inboxId, 'Are you there?'),
            'turn' => fn () => $this->runQueuedReply(),
        ], function () use ($start): void {
            $this->assertSame(AgentStartStatus::Running, $start()->status);
            $this->assertSame([StartStep::CopyProject], $start()->stepsThatAre(StartStepStatus::Running));
        });

        $this->journal->dispatched([
            'files' => fn () => $this->runQueued(PrepareProjectRepository::class),
            'folder' => fn () => $this->runQueued(PrepareProjectCheckout::class),
            'turn' => fn () => $this->runQueuedReply(),
        ], function () use ($start, $agent): void {
            $actor = $this->app->make(ActorResolver::class)->actorOf($agent->actorId);
            $folder = $this->app->make(WorkingFolderReader::class)->folderOf($actor);

            $this->assertSame(AgentStartStatus::Finished, $start()->status);
            $this->assertSame(ProjectFolderSource::FOLDER, $folder->path);
        });
    }

    public function test_a_project_that_could_not_be_made_fails_the_start_with_its_reason(): void
    {
        [$agent, $inboxId] = $this->agentAboutToStart();
        $start = static fn (): AgentStart => AgentStart::query()->forActorId($agent->actorId)->sole();

        $this->journal->dispatched([
            'project' => new CreateProjectCommand(CreateProjectData::newRepository('Bookshop')),
            'chat' => fn (array $given) => event($this->chatStarted($inboxId, $agent, $given['project'])),
            'message' => fn () => $this->domain(InboxesApi::class)->send($inboxId, 'Are you there?'),
            'turn' => fn () => $this->runQueuedReply(),
            'git fails' => fn () => $this->failNextContainer(),
            'files' => fn () => $this->runQueued(PrepareProjectRepository::class),
            'folder' => fn () => $this->runQueued(PrepareProjectCheckout::class),
            'turn after' => fn () => $this->runQueuedReply(),
        ], function () use ($start): void {
            $checkout = ProjectCheckout::query()->sole();

            $this->assertSame(ProjectCheckoutStatus::Failed, $checkout->status);
            $this->assertSame(__('projects.refused.repository_not_started'), $checkout->failureReason()->get());
            $this->assertSame(AgentStartStatus::Failed, $start()->status);
        });
    }

    public function test_a_project_without_files_gets_no_folder_and_the_chat_says_so(): void
    {
        [$agent, $inboxId] = $this->agentAboutToStart();

        $this->journal->dispatched([
            'project' => new CreateProjectCommand(CreateProjectData::new('Bookshop')),
            'chat' => fn (array $given) => event($this->chatStarted($inboxId, $agent, $given['project'])),
        ], function (): void {
            $this->assertSame(0, ProjectCheckout::query()->count());
        });

        $this->assertNotEmpty($this->domain(InboxesApi::class)->findMessages(MessageFilters::inInbox($inboxId), new Ids()));
    }

    /**
     * An agent with its chat, on a Docker that only looks on, and jobs that wait to be run.
     *
     * @return array{AgentResource, string}
     */
    private function agentAboutToStart(): array
    {
        Queue::fakeExcept([DeliverMessage::class]);

        $this->agentsDocker();

        $user = $this->actor();
        $agent = $this->agentOn($this->codexAccount('Agent'));
        $inboxId = $this->openInbox('Talk', [$user, $agent])->id;
        $sessions = $this->mock(SessionRunner::class);

        $sessions->shouldReceive('assertImageReady');
        $sessions->shouldReceive('stepsOf')->andReturn([]);
        $sessions->shouldReceive('request')->andReturn(new None());

        return [$agent, $inboxId];
    }

    /**
     * The news that the agent's chat started on the project.
     */
    private function chatStarted(string $inboxId, AgentResource $agent, ProjectContract $project): ChatStartedInProject
    {
        return new ChatStartedInProject($inboxId, $agent->actorId, $project->id);
    }

    /**
     * Runs the newest queued job of the class.
     *
     * @param  class-string<StorageJob>  $class
     */
    private function runQueued(string $class): void
    {
        $job = Queue::pushed($class)->last();
        $docker = $this->app->make(DockerService::class);

        $docker->output = "commit 0123456789abcdef0123456789abcdef01234567\nbranch main\n";

        $this->app->call($job->handle(...));
    }

    /**
     * Has the next container end with an error, as a Git that could not run.
     */
    private function failNextContainer(): void
    {
        $docker = $this->app->make(DockerService::class);

        $docker->containerExitCodes = [count($docker->startedContainers) => 1];
    }

    /**
     * Runs the newest queued reply.
     */
    private function runQueuedReply(): void
    {
        $reply = Queue::pushed(ReplyToMessage::class)->last();

        $this->app->call($reply->handle(...));
    }

    /**
     * Starts a chat with a new agent in the project.
     */
    private function startChatIn(Project $project, bool $isRepositoryOpened): void
    {
        $agent = $this->newActor();
        $inboxId = $this->openInbox('Atlas', [$agent])->id;

        $this->app->make(CreateCheckoutOfNewAgent::class)->handle(new ChatStartedInProject(
            $inboxId,
            $agent->actorId(),
            $project->id,
            isRepositoryOpened: $isRepositoryOpened,
        ));
    }

    public function test_a_folder_another_agent_writes_in_keeps_the_chat_and_says_why_in_it(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $data = CreateStorageLockData::new('Ada');
        $storageId = $project->getFolderStorage()->id;

        $this->dispatch(new CreateStorageLockCommand($project->id, $storageId, $this->newActor()->actorId(), $data));

        $agent = $this->newActor();
        $inboxes = $this->domain(InboxesApi::class);
        $inboxId = $this->openInbox('Atlas', [$agent])->id;

        $event = new ChatStartedInProject(
            $inboxId,
            $agent->actorId(),
            $project->id,
            new Some(FolderMode::ProjectFolder->value),
        );

        $this->app->call([$this->app->make(CreateCheckoutOfNewAgent::class), 'handle'], ['event' => $event]);

        $written = $inboxes->findMessages(MessageFilters::inInbox($inboxId)->last(1))->values()->sole();

        $this->assertSame(ProjectRefused::folderLockedBy('Ada')->getMessage(), $written->body);
        $this->assertSame($agent->actorId(), $written->actorId);
        $this->assertSame(0, $project->countCheckouts());
    }

    public function test_the_new_agent_s_folder_is_docked_only_in_the_chat_that_was_started(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $agent = $this->newActor();
        $inboxId = $this->openInbox('Atlas', [$agent])->id;
        $secondChatId = $this->openInbox('Other', [$agent])->id;

        $event = new ChatStartedInProject(
            $inboxId,
            $agent->actorId(),
            $project->id,
            new Some(FolderMode::SeparateCopy->value),
        );

        $this->app->call([$this->app->make(CreateCheckoutOfNewAgent::class), 'handle'], ['event' => $event]);

        $this->assertSame(1, DockItem::query()->openIn($inboxId)->count());
        $this->assertSame(0, DockItem::query()->openIn($secondChatId)->count());
    }

    public function test_the_agent_of_a_chat_started_in_a_project_has_its_checkout_before_any_queued_work_ran(): void
    {
        $this->actor();

        $project = $this->readyProject();

        Queue::fake();

        $data = CreateChatData::new('Atlas', 'haiku', 'low', FolderMode::SeparateCopy->value);

        $conversation = $this->dispatch(new CreateChatCommand($this->sharedAccountId(), $data, new Some($project->id)));

        $agentActorId = $this->domain(InboxesApi::class)
            ->findMany(InboxFilters::all()->withMembers()->only($conversation->inbox->id))
            ->sole()
            ->memberActorIds();

        $checkout = $project->allCheckouts()->sole();

        $this->assertContains($checkout->actor_id, $agentActorId);
        $this->assertSame(ProjectCheckoutStatus::Preparing, $checkout->status);
    }
}
