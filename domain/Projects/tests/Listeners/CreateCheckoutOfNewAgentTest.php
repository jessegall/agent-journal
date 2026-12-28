<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Listeners;

use App\Engine\Options\Some;
use Domain\Chat\Commands\CreateChat\CreateChatCommand;
use Domain\Chat\Data\CreateChatData;
use Domain\Chat\Events\ChatStartedInProject;
use Domain\Chat\Models\DockItem;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Projects\Commands\CreateStorageLock\CreateStorageLockCommand;
use Domain\Projects\Data\CreateStorageLockData;
use Domain\Projects\Enums\FolderMode;
use Domain\Projects\Enums\ProjectCheckoutStatus;
use Domain\Projects\Events\ProjectGivenToChat;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Listeners\CreateCheckoutOfNewAgent;
use Domain\Projects\Models\Project;
use Domain\Projects\Tests\Support\AllowsFolderAgents;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CreateCheckoutOfNewAgent::class)]
final class CreateCheckoutOfNewAgentTest extends EngineTestCase
{
    use AllowsFolderAgents;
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
