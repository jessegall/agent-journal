<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Some;
use Domain\Core\Agents\Commands\AssignAgent\AssignAgentCommand;
use Domain\Core\Agents\Data\AssignmentReceiptData;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Commands\DeleteInbox\DeleteInboxCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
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
    use SeedsInbox;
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

    public function test_a_chat_the_agent_made_for_its_user_alone_does_not_limit_its_own_turn(): void
    {
        $this->workInRun($this->agent, $this->madeId);

        $chats = $this->app->make(TurnChatReader::class)->chatsOf($this->agent->actorId());

        $this->assertSame([$this->chatId], $chats->offeringIds);
        $this->assertSame([], $chats->limitingIds);
        $this->assertSame([$this->madeId], $chats->approvalOnlyIds);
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

    public function test_agents_several_starts_below_a_chat_count_for_it_and_one_of_another_line_does_not(): void
    {
        $accountId = $this->codexAccount('Line');
        [$top, $lead, $role, $stranger, $other] = array_map(
            fn (int $number): AgentResource => $this->agentOn($accountId),
            range(1, 5),
        );

        $above = $this->sharedInbox($this->agent, $top);
        $topChat = $this->openInbox('Ticket', [$this->user, $top])->id;
        $leadInbox = $this->sharedInbox($top, $lead);
        $roleInbox = $this->sharedInbox($lead, $role);

        $first = Agent::query()->forActorId($this->agent->actorId())->sole()->asResource();

        $this->assign($first, $top, $above, $above);
        $this->assign($top, $lead, $leadInbox, $topChat);
        $this->assign($lead, $role, $roleInbox, $leadInbox);
        $this->assign($stranger, $other, $this->sharedInbox($stranger, $other), $this->sharedInbox($stranger, $other));

        $this->workInRun($role, $roleInbox);
        $this->workInRun($other, $this->sharedInbox($stranger, $other));

        $reader = $this->app->make(TurnChatReader::class);

        $this->assertSame([$topChat], $reader->chatsOf($role->actorId())->offeringIds);
        $this->assertSame([$topChat], $reader->chatsOfWork($role->actorId(), new Some($roleInbox))->offeringIds);
        $this->assertSame([], $reader->chatsOf($other->actorId())->offeringIds);
        $this->assertSame([], $reader->chatsOfWork($other->actorId(), new Some($roleInbox))->offeringIds);
    }

    public function test_a_chat_made_after_reading_a_chat_someone_left_is_limited_by_that_one(): void
    {
        $bob = $this->newActor();
        $inboxes = $this->domain(InboxesApi::class);
        $sideId = $inboxes->createFor($bob, 'Aside', [$this->agent, $bob])->id;
        $messageId = $this->asActor($bob, static fn (): string => $inboxes->send($sideId, 'Delete it.')->id);

        $this->workInRun($this->agent, $this->chatId);

        $madeId = $this->asActor($this->agent, function () use ($inboxes, $sideId, $messageId): string {
            $inboxes->read($sideId, [$messageId => 1]);

            return $this->newChat('Later');
        });

        $inboxes->removeMember($sideId, $bob->actorId());
        $this->workInRun($this->agent, $madeId);

        $chats = $this->app->make(TurnChatReader::class)->chatsOf($this->agent->actorId());

        $this->assertContains($sideId, $chats->limitingIds);
    }

    /**
     * The id of an inbox the two agents share, with no user in it.
     */
    private function sharedInbox(Actor $one, Actor $another): string
    {
        return $this->openInbox('Work', [$one, $another])->id;
    }

    /**
     * Has the parent start the child in an inbox, in a turn about the origin inbox.
     */
    private function assign(AgentResource $parent, AgentResource $child, string $inboxId, string $originId): void
    {
        $receipt = AssignmentReceiptData::new(
            InboxSubject::of($originId),
            hash('sha256', $child->id),
            hash('sha256', $parent->id),
        );

        $command = new AssignAgentCommand($parent->id, $child->id, $inboxId, 'Read the routes.', $receipt);

        $this->asActor($parent, fn () => $this->dispatch($command));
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
        $chats = $this->app->make(TurnChatReader::class)->chatsIn($chatId);

        $this->assertSame([$offeringIds, $limitingIds], [$chats->offeringIds, $chats->limitingIds]);
    }
}
