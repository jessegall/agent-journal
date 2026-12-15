<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Listeners;

use App\Engine\Projects\Enums\FolderMode;
use App\Engine\Testing\Attributes\ListenerTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Commands\CreateChat\CreateChatCommand;
use Domain\Chat\Data\CreateChatData;
use Domain\Chat\Events\ChatStartedInProject;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Projects\Enums\ProjectCheckoutStatus;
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
        $agentActorId = $this->newActor()->getKey();
        $event = new ChatStartedInProject('01JCHAT', $agentActorId, $project->id, FolderMode::SeparateCopy);

        $this->app->call([$this->app->make(CreateCheckoutOfNewAgent::class), 'handle'], ['event' => $event]);

        $checkout = $project->allCheckouts()->sole();

        $this->assertSame($agentActorId, $checkout->actor_id);
        $this->assertSame(FolderMode::SeparateCopy, $checkout->mode);
        $this->assertSame(ProjectCheckoutStatus::Preparing, $checkout->status);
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

        $inbox = $this->dispatch(new CreateChatCommand($this->accountId(), $data, new Some($project->id), None::create(), None::create()));
        $agentActorId = $this->domain(InboxesApi::class)->memberIdsOf($inbox->id);
        $checkout = $project->allCheckouts()->sole();

        $this->assertContains($checkout->actor_id, $agentActorId);
        $this->assertSame(ProjectCheckoutStatus::Preparing, $checkout->status);
    }
}
