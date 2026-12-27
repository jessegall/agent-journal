<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Commands\DeleteInbox\DeleteInboxCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Integrations\Commands\SetChatAccount\SetChatAccountCommand;
use Domain\Integrations\Data\SetChatAccountData;
use Domain\Integrations\Enums\ChatAccountAccess;
use Domain\Integrations\Support\TurnChatReader;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(TurnChatReader::class)]
final class TurnChatReaderTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsIntegrations;

    private Actor $user;

    private Actor $agent;

    private string $chatId = '';

    private string $madeId = '';

    /**
     * A chat of a user, and one the agent made in it with that same user.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->fakeSecrets();
        $this->fakeGithub();

        $this->user = $this->actor();
        $this->agent = $this->agentActor();
        $this->chatId = $this->newChat('Work');

        $this->workInRun($this->agent, $this->chatId);

        $this->madeId = $this->asActor($this->agent, fn (): string => $this->newChat('Made'));
    }

    public function test_a_chat_an_agent_made_allows_what_the_chat_it_was_made_in_allows(): void
    {
        $this->assertChats($this->madeId, [$this->chatId], [$this->madeId]);
    }

    public function test_a_chat_made_in_a_made_chat_goes_back_to_the_chat_of_the_user(): void
    {
        $this->workInRun($this->agent, $this->madeId);

        $deeperId = $this->asActor($this->agent, fn (): string => $this->newChat('Deeper'));

        $this->assertChats($deeperId, [$this->chatId], [$this->madeId, $deeperId]);
    }

    public function test_a_chat_a_user_made_counts_for_itself(): void
    {
        $gardenId = $this->newChat('Garden');

        $this->assertChats($gardenId, [$gardenId], []);
    }

    public function test_an_account_a_user_chose_for_a_made_chat_sets_it_free(): void
    {
        $account = $this->connectedAccount($this->user);

        $access = SetChatAccountData::new($this->madeId, ChatAccountAccess::All);

        $this->dispatch(new SetChatAccountCommand($account->id, $access));

        $this->assertChats($this->madeId, [$this->madeId], []);
    }

    public function test_a_made_chat_allows_nothing_once_the_chat_it_was_made_in_is_gone(): void
    {
        $this->dispatch(new DeleteInboxCommand($this->chatId));

        $this->assertChats($this->madeId, [], [$this->chatId, $this->madeId]);
    }

    /**
     * The id of a new chat of the user with the agent, made by whoever acts.
     */
    private function newChat(string $label): string
    {
        return $this->domain(InboxesApi::class)->createFor($this->user, $label, [$this->user, $this->agent])->id;
    }

    /**
     * Checks which chats offer their accounts to a turn in the chat, and which limit them.
     *
     * @param  string  $chatId
     * @param  list<string>  $offeringIds
     * @param  list<string>  $limitingIds
     */
    private function assertChats(string $chatId, array $offeringIds, array $limitingIds): void
    {
        $this->workInRun($this->agent, $chatId);

        $chats = $this->app->make(TurnChatReader::class)->chatsOf($this->agent->actorId());

        $this->assertSame([$offeringIds, $limitingIds], [$chats->offeringIds, $chats->limitingIds]);
        $this->assertEquals($chats, $this->app->make(TurnChatReader::class)->chatsIn($chatId));
    }
}
