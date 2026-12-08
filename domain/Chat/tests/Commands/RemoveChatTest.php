<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Inboxes\Models\Inbox;
use App\Messages\Models\Message;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Inboxes\InboxResolver;
use App\Resolvers\Inboxes\ParentInboxResolver;
use App\Sessions\Jobs\StopDepartingSession;
use Domain\Chat\Commands\RemoveChat\RemoveChatCommand;
use Domain\Chat\Commands\StartChat\StartChatCommand;
use Domain\Chat\Jobs\FinishChatRemoval;
use Domain\Chat\Tests\TestCase;
use Illuminate\Support\Facades\Queue;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Support\CommitsHookRecords;
use Tests\Support\Entries\Attributes\TestsCommand;

#[TestsCommand(RemoveChatCommand::class)]
final class RemoveChatTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = ['agent_stacks', 'agent_stops', 'shell_receipts'];

    public function test_removal_waits_for_the_agent_tree_to_stop_and_keeps_other_chats(): void
    {
        $this->journal->owner()->installProfiles()->installInboxes()
            ->agent('Lead')->subagent('Lead', 'Reader')->subagent('Reader', 'Scout')->idleAgent('Writer');
        $chat = $this->chatWith('Lead');
        $kept = $this->chatWith('Writer');
        $childChat = ParentInboxResolver::forAgent($this->journal->agentCalled('Reader'))->resolve()->get();
        $grandchildChat = ParentInboxResolver::forAgent($this->journal->agentCalled('Scout'))->resolve()->get();
        $this->assertNotNull($childChat);
        $this->assertNotNull($grandchildChat);

        Queue::fake([StopDepartingSession::class, FinishChatRemoval::class]);
        $this->journal->asOwner(new RemoveChatCommand($chat));

        $this->assertTrue(InboxResolver::one($chat)->resolve()->is_removing);
        Queue::assertPushed(StopDepartingSession::class, 3);

        foreach (['Lead', 'Reader', 'Scout'] as $name) {
            $this->assertTrue($this->journal->agentCalled($name)->refresh()->isRetired());
            $this->assertTrue($this->journal->sessionOf($name)->refresh()->isDeparting());
        }

        foreach (Queue::pushed(StopDepartingSession::class) as $stop) {
            $this->app->call([$stop, 'handle']);
        }

        $removal = Queue::pushed(FinishChatRemoval::class)->sole();
        $this->app->call([$removal, 'handle']);

        $removed = [$chat, $childChat->id, $grandchildChat->id];
        $this->assertFalse(Inbox::query()->whereKey($removed)->exists());
        $this->assertFalse(Message::query()->inInboxes($removed)->exists());
        $this->assertTrue(Inbox::query()->whereKey($kept)->exists());

        foreach (['Lead', 'Reader', 'Scout'] as $name) {
            $this->assertTrue($this->journal->agentCalled($name)->refresh()->isDeleted());
            $this->assertNull(AgentResolver::one($this->journal->agentCalled($name)->id)->resolve()->liveSession);
        }
    }

    private function chatWith(string $name): string
    {
        return $this->journal->asOwner(new StartChatCommand([
            $this->journal->actorCalled('Owner'),
            $this->journal->actorCalled($name),
        ], firstMessage: 'Read this.'))->get()->id;
    }

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...parent::bootedDomains());
    }
}
