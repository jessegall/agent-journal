<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Commands;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Agents\AgentsApi;
use Domain\Core\Agents\Commands\StartConversation\StartConversationCommand;
use Domain\Core\Agents\Data\StartConversationData;
use Domain\Core\Inboxes\InboxesApi;
use Illuminate\Database\Eloquent\ModelNotFoundException;

#[CommandTest(StartConversationCommand::class)]
final class StartConversationTest extends EngineTestCase
{
    public function test_a_conversation_is_a_new_agent_and_an_inbox_of_the_two(): void
    {
        $user = $this->actor();

        $conversation = $this->dispatch(new StartConversationCommand($this->accountId(), $this->conversationData()));

        $members = $this->domain(InboxesApi::class)->memberIdsOf($conversation->inboxId);

        $this->assertEqualsCanonicalizing([$user->getKey(), $conversation->agentActorId], $members);
        $this->assertTrue($this->domain(AgentsApi::class)->isAgent($conversation->agentActorId));
        $this->assertDatabaseHas('actors', ['id' => $conversation->agentActorId, 'name' => 'Ada']);
    }

    public function test_an_unknown_account_is_refused_and_starts_nothing(): void
    {
        $this->actor();

        $this->assertThrows(
            fn () => $this->dispatch(new StartConversationCommand('01ARZ3NDEKTSV4RRFFQ69G5FAV', $this->conversationData())),
            ModelNotFoundException::class,
        );

        $this->assertDatabaseCount('inboxes', 0);
        $this->assertDatabaseCount('agents', 0);
    }

    /**
     * A conversation labelled Talk with an agent named Ada.
     */
    private function conversationData(): StartConversationData
    {
        return StartConversationData::from([
            'label' => 'Talk',
            'agent' => [
                'name' => 'Ada',
                'driver' => StreamJsonDriver::class,
                'model' => 'haiku',
                'effort' => 'low',
            ],
        ]);
    }
}
