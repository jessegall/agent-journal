<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Actors\ActorsStore;
use Domain\Agents\AgentsStore;
use Domain\Agents\Data\CreateAgentData;
use Domain\Chat\Http\Controllers\CreateChatController;
use Domain\Inboxes\InboxesStore;

#[Tests(CreateChatController::class)]
final class CreateChatControllerTest extends EngineTestCase
{
    private const string LABEL = 'Fix the login';

    public function test_a_new_chat_holds_the_viewer_and_the_agent_and_opens(): void
    {
        $actors = $this->domain(ActorsStore::class);
        $participant = $actors->findOrFail($actors->create($this->actor())->id);
        $viewer = $this->actor();
        $agent = $this->domain(AgentsStore::class)->create($viewer, $participant, new CreateAgentData('Ada'));

        $response = $this->post('/chats', ['label' => self::LABEL, 'agent' => $agent->id]);

        $chat = $this->domain(InboxesStore::class)->listQuery($viewer)->first();
        $response->assertRedirect(route('chats.show', $chat->id));
        $this->assertSame(self::LABEL, $chat->label);
        $this->assertEqualsCanonicalizing([$viewer->getKey(), $participant->getKey()], $chat->memberActorIds());
    }
}
