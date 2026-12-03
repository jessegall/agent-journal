<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Machinery;

use App\Actors\ActorReference;
use App\Inboxes\Commands\OpenInbox\OpenInboxCommand;
use App\Problems\Contracts\ProblemConversation as ProblemConversationContract;
use Domain\Chat\Exceptions\ChatUnavailable;
use Domain\Chat\Support\ProblemConversation;
use Domain\Chat\Tests\TestCase;
use Illuminate\Support\Str;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsMachinery;

/**
 * With Chat installed, a problem is handed over in the owner's ordinary pair chat with the agent: the route of a chat
 * the owner is attached to is the chat's own, and a chat the owner is not attached to gives no route (story 'An owner
 * asks a running agent').
 */
#[TestsMachinery(ProblemConversation::class)]
final class ProblemConversationTest extends TestCase
{
    use CommitsHookRows;

    /**
     * Inboxes open with repeatable read, so these tests commit and empty what they wrote.
     */
    private const array TABLES = ['agent_stacks', 'shell_receipts'];

    public function test_chat_binds_the_conversation(): void
    {
        $this->assertInstanceOf(ProblemConversation::class, $this->app->make(ProblemConversationContract::class));
    }

    public function test_the_route_of_the_owners_pair_chat_is_the_chats_own(): void
    {
        $this->journal->owner()->idleAgent('Agent 2', 'agent');
        $agent = ActorReference::forAgent($this->journal->agentCalled('Agent 2')->id);
        $owner = ActorReference::forUser($this->journal->ownerUser()->id);
        $inboxId = $this->journal->asOwner(new OpenInboxCommand([$owner, $agent]));

        $url = $this->journal->asOwnerReading(
            fn () => $this->app->make(ProblemConversationContract::class)->authorizedUrl($inboxId),
        );

        $this->assertSame(route('chat.conversation', ['conversation' => $inboxId], false), $url);
    }

    public function test_a_chat_the_owner_is_not_attached_to_gives_no_route(): void
    {
        $this->journal->owner();

        $this->expectException(ChatUnavailable::class);

        $this->app->make(ProblemConversationContract::class)->authorizedUrl((string) Str::ulid());
    }
}
