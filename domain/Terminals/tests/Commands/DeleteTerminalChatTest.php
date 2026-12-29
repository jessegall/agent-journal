<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Commands;

use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Drivers\Accounts\Models\Account;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Support\AgentRunnerResolver;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Terminals\Commands\DeleteTerminalChat\DeleteTerminalChatCommand;
use Domain\Terminals\Commands\DisconnectTerminalChat\DisconnectTerminalChatCommand;
use Domain\Terminals\Events\TerminalChatDeleted;
use Domain\Terminals\Exceptions\TerminalChatRefused;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(DeleteTerminalChatCommand::class)]
final class DeleteTerminalChatTest extends EngineTestCase
{
    use SeedsAccounts;
    use StartsTerminalChats;

    public function test_the_agent_goes_on_in_the_journal_on_the_newest_account_it_may_use(): void
    {
        $chat = $this->closedChat();
        $this->codexAccount('Earlier');
        $this->travel(1)->second();
        $accountId = $this->codexAccount('Work');

        $this->recordEvents();

        $this->dispatch(new DeleteTerminalChatCommand($chat->id));

        $agent = Agent::query()->forActorIds([$chat->agent_actor_id])->firstOrFail();
        $account = Account::query()->findOrFail($accountId);

        $this->assertDatabaseMissing('terminal_chats', ['id' => $chat->id]);

        $this->assertTrue(
            $this->domain(AgentRunnerResolver::class)->claimingRunnerOf($chat->agent_actor_id)->isEmpty(),
        );

        $this->assertSame($accountId, $agent->account_id);
        $this->assertSame($account->provider->agentDriver(), $agent->driver);

        $this->assertRaised(
            TerminalChatDeleted::class,
            fn (TerminalChatDeleted $event): bool => $event->inboxId === $chat->inbox_id,
        );
    }

    public function test_without_an_account_the_journal_holds_nothing_changes(): void
    {
        $chat = $this->closedChat();

        $this->assertRefused(TerminalChatRefused::accountMissing('Codex'), $chat);
    }

    #[WritesRecords('a chat whose agent was deleted before its tie to the terminal went with it')]
    public function test_of_an_agent_that_is_gone_only_the_tie_is_deleted(): void
    {
        $chat = $this->closedChat();

        Agent::query()->forActorIds([$chat->agent_actor_id])->toBase()->delete();

        $this->dispatch(new DeleteTerminalChatCommand($chat->id));

        $this->assertDatabaseMissing('terminal_chats', ['id' => $chat->id]);
    }

    public function test_a_chat_that_is_open_in_its_terminal_is_refused(): void
    {
        $run = $this->startedChat();
        $chat = TerminalChat::query()->forRun($run->id)->firstOrFail();

        $this->codexAccount('Work');

        $this->assertRefused(TerminalChatRefused::stillOpen(), $chat);
    }

    /**
     * A chat whose terminal closed.
     */
    private function closedChat(): TerminalChat
    {
        $run = $this->startedChat();
        $chat = TerminalChat::query()->forRun($run->id)->firstOrFail();

        $this->dispatch(new DisconnectTerminalChatCommand($chat->id));

        return $chat->fresh();
    }

    /**
     * Asserts the chat stays with its terminal, for the reason given.
     */
    private function assertRefused(TerminalChatRefused $reason, TerminalChat $chat): void
    {
        try {
            $this->dispatch(new DeleteTerminalChatCommand($chat->id));

            $this->fail();
        } catch (DomainRefusal $refusal) {
            $this->assertSame($reason->getMessage(), $refusal->getMessage());
        }

        $this->assertDatabaseHas('terminal_chats', ['id' => $chat->id]);
    }
}
