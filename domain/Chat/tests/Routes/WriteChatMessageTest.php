<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Http\Controllers\WriteChatMessageController;
use Domain\Inboxes\Data\CreateInboxData;
use Domain\Inboxes\InboxesDomain;
use Domain\Inboxes\Resources\InboxResource;

#[Tests(WriteChatMessageController::class)]
final class WriteChatMessageTest extends EngineTestCase
{
    public function test_the_message_lands_in_the_chat_as_the_actor(): void
    {
        $chat = $this->chat();
        $actor = $this->app->make(CurrentActor::class)->actor();

        $this->from("/chats/{$chat->id}")->post("/chats/{$chat->id}/messages", ['body' => 'Hello'])->assertRedirect("/chats/{$chat->id}");

        $this->assertDatabaseHas('messages', ['inbox_id' => $chat->id, 'actor_id' => $actor->getKey(), 'body' => 'Hello']);
    }

    private function chat(): InboxResource
    {
        $actor = $this->actor();

        return $this->domain(InboxesDomain::class)->create($actor, new CreateInboxData('Talk'), [$actor]);
    }
}
