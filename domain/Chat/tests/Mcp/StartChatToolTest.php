<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Mcp;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Drivers\Codex\CodexAccountProvider;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Mcp\JournalServer;
use Domain\Chat\Marks\StartedChatMark;
use Domain\Chat\Mcp\Tools\StartChatTool;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Data\StartedConversationData;
use Domain\Core\Agents\Exceptions\AgentChoiceRefused;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Events\InboxMemberRemoved;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Profiles\Commands\CreateProfile\CreateProfileCommand;
use Domain\Profiles\Contracts\ProfilesApi;
use Domain\Profiles\Data\CreateProfileData;
use Domain\Profiles\ProfileFilters;
use Tests\Support\Attributes\ToolTest;
use Tests\Support\EngineTestCase;

#[ToolTest(StartChatTool::class)]
final class StartChatToolTest extends EngineTestCase
{
    use SeedsAccounts;

    /**
     * The chat.
     */
    private const array CHAT = ['title' => 'Fix the login', 'message' => 'The login page answers 500. Find out why.'];

    public function test_an_agent_starts_a_chat_between_its_user_and_a_new_agent_and_is_not_in_it(): void
    {
        $user = $this->actor();
        $first = $this->conversation();
        $agent = $this->agentIn($first);

        $this->recordEvents();

        $this->asActor($agent, function () use ($agent, $first): void {
            $this->workInRun($agent, $first->inbox->id);

            JournalServer::tool(StartChatTool::class, self::CHAT)->assertHasNoErrors();
        });

        $this->assertNotRaised(InboxMemberRemoved::class);

        $started = Agent::query()->where('actor_id', '!=', $agent->actorId())->sole();
        $inboxes = $this->domain(InboxesApi::class);
        $message = $inboxes->findMessages(MessageFilters::acrossInboxes()->last(5))->values()->firstOrFail();
        $filters = InboxFilters::all()->withMembers()->only($message->inboxId);
        $chat = $inboxes->findMany($filters)[$message->inboxId];

        $this->assertEqualsCanonicalizing(
            [$user->actorId(), $started->actor_id],
            $chat->memberActorIds(),
        );
        $this->assertSame(self::CHAT['message'], $message->body);
        $this->assertSame($agent->actorId(), $message->actorId);
        $mark = ChatMark::query()->inInbox($first->inbox->id)->where('mark_key', StartedChatMark::KEY)->sole();

        $this->assertSame($message->inboxId, $mark->openedRecord()->get()->id);
        $this->assertSame('gpt-6-luna', $started->model->value);
    }

    public function test_the_new_agent_of_one_signed_in_on_the_users_machine_runs_on_an_account_the_journal_holds(): void
    {
        $this->actor();

        $first = $this->conversation();
        $heldAccountId = $this->codexAccount('Held');
        $agent = $this->agentIn($first);

        $this->signInOnOwnMachine($first);

        $this->asActor($agent, function () use ($agent, $first): void {
            $this->workInRun($agent, $first->inbox->id);

            JournalServer::tool(StartChatTool::class, self::CHAT)->assertHasNoErrors();
        });

        $started = Agent::query()->where('actor_id', '!=', $agent->actorId())->sole();

        $this->assertSame($heldAccountId, $started->account_id);
    }

    public function test_an_agent_signed_in_on_the_users_machine_is_refused_when_the_journal_holds_no_account(): void
    {
        $this->actor();

        $first = $this->conversation();
        $agent = $this->agentIn($first);

        $this->signInOnOwnMachine($first);

        $this->asActor($agent, function () use ($agent, $first): void {
            $this->workInRun($agent, $first->inbox->id);

            JournalServer::tool(StartChatTool::class, self::CHAT)->assertHasErrors([
                __('chat.chat_start_refused.without_held_account', ['provider' => new CodexAccountProvider()->label()]),
            ]);
        });

        $this->assertSame(1, Agent::query()->count());
    }

    public function test_the_new_agent_works_by_the_profile_named_on_its_model_and_provider(): void
    {
        $this->actor();

        $first = $this->conversation();
        $claudeAccountId = $this->heldAccount(new ClaudeAccountProvider(), 'Held');
        $agent = $this->agentIn($first);
        $profile = $this->dispatch(new CreateProfileCommand(CreateProfileData::new(
            name: 'Checker',
            driver: new ClaudeAccountProvider(),
            model: 'sonnet',
            brief: 'Check the server.',
        )));

        $this->asActor($agent, function () use ($agent, $first, $profile): void {
            $this->workInRun($agent, $first->inbox->id);

            JournalServer::tool(StartChatTool::class, [...self::CHAT, 'profile' => $profile->id])->assertHasNoErrors();
        });

        $started = Agent::query()->where('actor_id', '!=', $agent->actorId())->sole();
        $worksBy = $this->domain(ProfilesApi::class)->findMany(ProfileFilters::forAgent($started->actor_id));

        $this->assertSame($profile->id, $worksBy->values()->firstOrFail()->id);
        $this->assertSame('sonnet', $started->model->value);
        $this->assertSame($claudeAccountId, $started->account_id);
    }

    public function test_an_effort_the_provider_does_not_have_is_refused_with_those_it_has(): void
    {
        $this->actor();

        $first = $this->conversation();
        $agent = $this->agentIn($first);

        $this->asActor($agent, function () use ($agent, $first): void {
            $this->workInRun($agent, $first->inbox->id);

            $refused = AgentChoiceRefused::unknownEffort('huge', new CodexAccountProvider()->effortKeys());

            JournalServer::tool(StartChatTool::class, [...self::CHAT, 'effort' => 'huge'])
                ->assertHasErrors([$refused->getMessage()]);
        });

        $this->assertSame(1, Agent::query()->count());
    }

    public function test_an_agent_in_a_chat_without_a_user_such_as_a_subagent_is_refused(): void
    {
        $this->actor();

        $parent = $this->agentIn($this->conversation());
        $child = $this->agentIn($this->conversation());
        $inbox = $this->domain(InboxesApi::class)->create(label: 'Route review', members: [$parent, $child]);

        $this->asActor($child, function () use ($child, $inbox): void {
            $this->workInRun($child, $inbox->id);

            JournalServer::tool(StartChatTool::class, self::CHAT)->assertHasErrors([
                __('chat.chat_start_refused.without_user'),
            ]);
        });

        $this->assertSame(2, Agent::query()->count());
    }

    /**
     * Makes the account of the chat's agent the sign-in on its user's own machine.
     */
    private function signInOnOwnMachine(StartedConversationData $conversation): void
    {
        $agent = Agent::query()->where('actor_id', $conversation->agentActorId)->sole();

        Account::query()->whereKey($agent->account_id)->update(['actor_id' => $this->current()->actor()->actorId()]);
    }

    /**
     * A chat of the user with an agent of its own.
     */
    private function conversation(): StartedConversationData
    {
        return $this->domain(AgentsApi::class)->startConversation(
            $this->codexAccount('Work'),
            label: 'Talk',
            driver: new CodexAccountProvider()->agentDriver(),
            model: 'gpt-6-luna',
            effort: 'high',
        );
    }

    /**
     * @param  StartedConversationData  $conversation
     * @return Actor
     */
    private function agentIn(StartedConversationData $conversation): Actor
    {
        return $this->app->make(ActorResolver::class)->actorOf($conversation->agentActorId);
    }
}
