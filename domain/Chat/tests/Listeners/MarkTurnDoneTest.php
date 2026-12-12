<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Listeners;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Commands\CreateChatMark\CreateChatMarkCommand;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Enums\ChatMarkType;
use Domain\Chat\Listeners\MarkTurnDone;
use Domain\Core\Actors\ActorsStore;
use Domain\Core\Agents\AgentsStore;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\InboxesStore;
use PhpOption\None;

#[Tests(MarkTurnDone::class)]
final class MarkTurnDoneTest extends EngineTestCase
{
    public function test_an_agents_reply_is_followed_by_the_done_mark_and_the_viewers_is_not(): void
    {
        $user = $this->actor();
        $actors = $this->domain(ActorsStore::class);
        $agent = $actors->findOrFail($actors->create()->id);

        $this->domain(AgentsStore::class)->create($agent, $this->accountId(), CreateAgentData::from([
            'name' => 'Ada',
            'driver' => StreamJsonDriver::class,
            'model' => 'haiku',
            'effort' => 'low',
        ]));

        $inboxes = $this->domain(InboxesStore::class);
        $chat = $inboxes->create(CreateInboxData::from(['label' => 'Talk']), [$user]);

        $inboxes->createMessage($chat->id, CreateMessageData::from(['body' => 'Hello']));
        $this->assertDatabaseMissing('chat_marks', ['type' => 'done']);

        $inboxes->addMember($chat->id, $agent);
        $this->asActor($agent, fn () => $inboxes->createMessage($chat->id, CreateMessageData::from(['body' => 'Hi'])));

        $this->assertDatabaseHas('chat_marks', [
            'inbox_id' => $chat->id,
            'type' => 'done',
            'actor_id' => $agent->getKey(),
        ]);
    }

    public function test_a_stopped_turn_gets_no_done_mark(): void
    {
        $user = $this->actor();
        $actors = $this->domain(ActorsStore::class);
        $agent = $actors->findOrFail($actors->create()->id);

        $this->domain(AgentsStore::class)->create($agent, $this->accountId(), CreateAgentData::from([
            'name' => 'Ada',
            'driver' => StreamJsonDriver::class,
            'model' => 'haiku',
            'effort' => 'low',
        ]));

        $inboxes = $this->domain(InboxesStore::class);
        $chat = $inboxes->create(CreateInboxData::from(['label' => 'Talk']), [$user, $agent]);
        $this->asActor($agent, fn () => $this->dispatch(new CreateChatMarkCommand($chat->id, CreateChatMarkData::from(['type' => ChatMarkType::Stopped]), None::create())));

        $this->asActor($agent, fn () => $inboxes->createMessage($chat->id, CreateMessageData::from(['body' => 'Partly done'])));

        $this->assertDatabaseMissing('chat_marks', ['inbox_id' => $chat->id, 'type' => 'done']);
    }
}
