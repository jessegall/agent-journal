<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Listeners;

use App\Engine\Projects\Enums\FolderMode;
use App\Engine\Testing\Attributes\ListenerTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Commands\CreateChat\CreateChatCommand;
use Domain\Chat\Data\CreateChatData;
use Domain\Chat\Events\ChatStartedInProject;
use Domain\Chat\Models\DockItem;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Projects\Commands\CreateStorageLock\CreateStorageLockCommand;
use Domain\Projects\Data\CreateStorageLockData;
use Domain\Projects\Enums\ProjectCheckoutStatus;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Listeners\CreateCheckoutOfNewAgent;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Support\Facades\Queue;
use PhpOption\None;
use PhpOption\Some;

#[ListenerTest(CreateCheckoutOfNewAgent::class)]
final class CreateCheckoutOfNewAgentTest extends EngineTestCase
{
    use SeedsStorage;

    public function test_an_agent_given_a_project_gets_the_folder_it_chose_as_itself(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $agent = $this->newActor();
        $agentActorId = $agent->getKey();
        $chatId = $this->domain(InboxesApi::class)->create(CreateInboxData::from(['label' => 'Atlas']), [$agent])->id;
        $event = new ChatStartedInProject($chatId, $agentActorId, $project->id, FolderMode::SeparateCopy);

        $this->app->call([$this->app->make(CreateCheckoutOfNewAgent::class), 'handle'], ['event' => $event]);

        $checkout = $project->allCheckouts()->sole();

        $this->assertSame($agentActorId, $checkout->actor_id);
        $this->assertSame(FolderMode::SeparateCopy, $checkout->mode);
        $this->assertSame(ProjectCheckoutStatus::Preparing, $checkout->status);
    }

    public function test_a_folder_another_agent_writes_in_keeps_the_chat_and_says_why_in_it(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $holderData = CreateStorageLockData::from(['holderName' => 'Ada']);
        $storageId = $project->getFolderStorage()->id;

        $this->dispatch(new CreateStorageLockCommand($project->id, $storageId, $this->newActor()->getKey(), $holderData));

        $agent = $this->newActor();
        $inboxes = $this->domain(InboxesApi::class);
        $chatId = $inboxes->create(CreateInboxData::from(['label' => 'Atlas']), [$agent])->id;
        $event = new ChatStartedInProject($chatId, $agent->getKey(), $project->id, FolderMode::ProjectFolder);

        $this->app->call([$this->app->make(CreateCheckoutOfNewAgent::class), 'handle'], ['event' => $event]);

        $written = $inboxes->messagesBefore($chatId, None::create(), 1)->sole();

        $this->assertSame(ProjectRefused::folderLockedBy('Ada')->getMessage(), $written->body);
        $this->assertSame($agent->getKey(), $written->actor_id);
        $this->assertSame(0, $project->countCheckouts());
    }

    public function test_the_new_agent_s_folder_is_docked_only_in_the_chat_that_was_started(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $agent = $this->newActor();
        $inboxes = $this->domain(InboxesApi::class);
        $chatId = $inboxes->create(CreateInboxData::from(['label' => 'Atlas']), [$agent])->id;
        $secondChatId = $inboxes->create(CreateInboxData::from(['label' => 'Other']), [$agent])->id;
        $event = new ChatStartedInProject($chatId, $agent->getKey(), $project->id, FolderMode::SeparateCopy);

        $this->app->call([$this->app->make(CreateCheckoutOfNewAgent::class), 'handle'], ['event' => $event]);

        $this->assertSame(1, DockItem::query()->openIn($chatId)->count());
        $this->assertSame(0, DockItem::query()->openIn($secondChatId)->count());
    }

    public function test_the_agent_of_a_chat_started_in_a_project_has_its_checkout_before_any_queued_work_ran(): void
    {
        $this->actor();

        $project = $this->readyProject();

        Queue::fake();

        $data = CreateChatData::from([
            'label' => 'Atlas',
            'model' => 'haiku',
            'effort' => 'low',
            'folderMode' => FolderMode::SeparateCopy,
        ]);

        $inbox = $this->dispatch(new CreateChatCommand($this->accountId(), $data, new Some($project->id), None::create(), None::create(), None::create(), None::create()));
        $agentActorId = $this->domain(InboxesApi::class)->memberIdsOf($inbox->id);
        $checkout = $project->allCheckouts()->sole();

        $this->assertContains($checkout->actor_id, $agentActorId);
        $this->assertSame(ProjectCheckoutStatus::Preparing, $checkout->status);
    }
}
