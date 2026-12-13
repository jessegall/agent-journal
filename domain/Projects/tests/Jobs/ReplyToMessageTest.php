<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Jobs;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Projects\Enums\FolderMode;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Actors\ActorsApi;
use Domain\Core\Agents\AgentsApi;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Projects\Commands\CreateProjectCheckout\CreateProjectCheckoutCommand;
use Domain\Projects\Data\CreateProjectCheckoutData;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Tests\Support\SeedsStorage;

#[Tests(ReplyToMessage::class)]
final class ReplyToMessageTest extends EngineTestCase
{
    use SeedsStorage;

    public function test_an_agent_whose_folder_is_being_prepared_replies_with_the_refusal_and_keeps_the_message_unread(): void
    {
        $user = $this->actor();
        $project = $this->readyProject();
        $actors = $this->domain(ActorsApi::class);
        $agentActor = $actors->findOrFail($actors->create()->id);

        $this->domain(AgentsApi::class)->create($agentActor, $this->accountId(), CreateAgentData::from([
            'name' => 'Ada',
            'driver' => StreamJsonDriver::class,
            'model' => 'haiku',
            'effort' => 'low',
        ]));

        $checkoutData = CreateProjectCheckoutData::from(['mode' => FolderMode::SeparateCopy]);

        $this->asActor($agentActor, fn () => $this->dispatch(new CreateProjectCheckoutCommand($project->id, $checkoutData)));

        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $inboxes->create(CreateInboxData::from(['label' => 'Talk']), [$user, $agentActor]);
        $message = $inboxes->createMessage($inbox->id, CreateMessageData::from(['body' => 'Run the tests']));

        $this->assertDatabaseHas('messages', [
            'inbox_id' => $inbox->id,
            'actor_id' => $agentActor->getKey(),
            'body' => ProjectRefused::folderPreparing()->getMessage(),
        ]);

        $this->assertSame([$message->id], $inboxes->unreadMessageIdsOf($inbox->id, $agentActor));
        $this->assertDatabaseMissing('agent_sessions', ['actor_id' => $agentActor->getKey()]);
    }
}
